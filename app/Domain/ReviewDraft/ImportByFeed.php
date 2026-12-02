<?php

namespace App\Domain\ReviewDraft;

use Carbon\Carbon;

use App\Models\ReviewSite;
use App\Models\ReviewDraft;
use App\Models\PartnerFeedLink;

use App\Domain\Feed\FeedLoadException;
use App\Domain\Feed\FeedResponse;
use App\Domain\Feed\FeedRunOutcome;
use App\Domain\Feed\Loader;
use App\Domain\Feed\Importer;
use App\Domain\PartnerFeedLink\RunRepository;

use App\Domain\Game\Repository as RepoGame;
use App\Domain\ReviewDraft\Builder as ReviewDraftBuilder;
use App\Domain\ReviewDraft\Director as ReviewDraftDirector;
use App\Domain\ReviewDraft\Repository as RepoReviewDraft;
use App\Domain\ReviewSite\Repository as ReviewSiteRepository;
use App\Domain\Url\StripUtm;
use App\Domain\GameTitleMatch\TitleMatch as GameTitleMatch;

use App\Exceptions\Review\AlreadyImported;
use App\Exceptions\Review\FeedUrlPrefixNotMatched;
use App\Exceptions\Review\HistoricEntry;
use App\Exceptions\Review\TitleRuleNotMatched;

class ImportByFeed
{
    /**
     * @var ReviewSite
     */
    private $reviewSite;

    /**
     * @var PartnerFeedLink
     */
    private $partnerFeedLink;

    private $logger;

    /**
     * @var \App\Domain\ReviewSite\Repository
     */
    private $repoReviewSite;

    /**
     * @var RepoReviewDraft
     */
    private $repoReviewDraft;

    /**
     * @var StripUtm
     */
    private $urlStripUtm;

    /**
     * The response behind the current run, when loadItems() fetched one. Recorded with the run.
     */
    protected ?FeedResponse $lastResponse = null;

    /**
     * Longest message stored for a failure that isn't a FeedLoadException. Those are one line
     * already; this guards against anything else that might carry a response body.
     */
    const MAX_STATUS_LENGTH = 500;

    public function __construct(
        private RepoGame $repoGame
    )
    {
        $this->repoReviewSite = new ReviewSiteRepository();
        $this->repoReviewDraft = new RepoReviewDraft();
        $this->urlStripUtm = new StripUtm();
    }

    public function setLogger($logger)
    {
        $this->logger = $logger;
    }

    public function setPartnerDetails(PartnerFeedLink $partnerFeedLink)
    {
        $this->setFeedLink($partnerFeedLink);
        $siteId = $this->partnerFeedLink->site_id;
        $this->reviewSite = $this->repoReviewSite->find($siteId);
    }

    /**
     * Sets just the feed link, without looking up the site it belongs to.
     *
     * For callers that only want the item builders (buildFromRss / buildFromAtom), which read
     * the feed link for its parse mode and nothing else. The feed probe uses this to read an
     * unsaved feed link that has no site yet, so it can report on a feed before any records
     * exist for it.
     */
    public function setFeedLink(PartnerFeedLink $partnerFeedLink)
    {
        $this->partnerFeedLink = $partnerFeedLink;
    }

    /**
     * Imports a feed: loads it, creates review drafts, and records how the run went.
     *
     * Only Live feeds are imported. Anything else (Test, Broken, Archived) is skipped before any
     * request is made and nothing is written, so it keeps its last real run status. Staff tools
     * that only test a feed (the title rule tester, the probe wizard) load it directly and never
     * come through here.
     *
     * Every import that gets past that check records its outcome on the feed link - success with
     * the counts, or failure with the error - including a feed that could not be loaded at all.
     * A load failure is rethrown after it is recorded, so callers still log it as before.
     */
    public function runImport()
    {
        $partnerFeedUrl = $this->partnerFeedLink->feed_url;

        if (!$this->partnerFeedLink->isLive()) {
            $this->logger->info(sprintf('Skipped feed %s: feed is %s, not Live',
                $this->partnerFeedLink->id, $this->partnerFeedLink->getFeedStatusDesc()));
            return;
        }

        $partnerName = $this->reviewSite->name;

        $this->logger->info(sprintf('Site %s: %s - Feed URL: %s', $this->reviewSite->id, $partnerName, $partnerFeedUrl));

        // Load the feed
        $this->lastResponse = null;
        try {
            $itemArray = $this->loadItems($partnerFeedUrl);
        } catch (FeedLoadException $e) {
            $this->recordFailure($e->getMessage(), $e->outcome, $e->response);
            throw $e;
        } catch (\Exception $e) {
            $this->recordFailure($e->getMessage(), FeedRunOutcome::ERROR);
            throw $e;
        }

        // Process the items
        $counts = $this->processItems($itemArray);
        if ($counts !== null) {
            $this->recordSuccess($counts['imported'], $counts['skipped']);
        }
    }

    /**
     * Fetches the feed and returns its items. Split out so tests can stand in for the network.
     */
    protected function loadItems($feedUrl)
    {
        $feedLoader = new Loader($this->partnerFeedLink);
        try {
            $feedLoader->loadByUrl($feedUrl);
        } finally {
            $this->lastResponse = $feedLoader->getResponse();
        }
        return $feedLoader->buildItemArray();
    }

    private function recordSuccess($imported, $skipped)
    {
        $now = Carbon::now();
        $status = sprintf('Imported: %s - Skipped: %s', $imported, $skipped);
        if ($this->partnerFeedLink->usesRelay()) {
            $status .= ' (via relay)';
        }

        $this->partnerFeedLink->was_last_run_successful = 1;
        $this->partnerFeedLink->last_run_status = $status;
        $this->partnerFeedLink->last_run_outcome = FeedRunOutcome::OK;
        $this->partnerFeedLink->last_run_at = $now;
        $this->partnerFeedLink->last_successful_run_at = $now;
        $this->partnerFeedLink->save();

        $this->recordRun([
            'run_at' => $now,
            'was_successful' => true,
            'outcome' => FeedRunOutcome::OK,
            'http_status' => $this->lastResponse?->statusCode,
            'content_type' => $this->lastResponse?->contentType,
            'message' => $status,
            'imported' => $imported,
            'skipped' => $skipped,
        ]);
    }

    private function recordFailure($message, $outcome, ?FeedResponse $response = null)
    {
        $now = Carbon::now();
        $message = mb_strimwidth(trim($message), 0, self::MAX_STATUS_LENGTH, '...');
        $response = $response ?? $this->lastResponse;

        $this->partnerFeedLink->was_last_run_successful = 0;
        $this->partnerFeedLink->last_run_status = $message;
        $this->partnerFeedLink->last_run_outcome = $outcome;
        $this->partnerFeedLink->last_run_at = $now;
        $this->partnerFeedLink->save();

        $this->recordRun([
            'run_at' => $now,
            'was_successful' => false,
            'outcome' => $outcome,
            'http_status' => $response?->statusCode,
            'content_type' => $response?->contentType,
            'message' => $message,
            'body_excerpt' => $response?->bodyExcerpt(),
        ]);
    }

    /**
     * Adds the run to the feed link's history. Split out so tests can capture it without a
     * database.
     */
    protected function recordRun(array $values)
    {
        (new RunRepository())->record((int) $this->partnerFeedLink->id, $values);
    }

    /**
     * @return array|null ['imported' => int, 'skipped' => int], or null if the run failed
     *                    (the failure is recorded on the feed link).
     */
    public function processItems($itemArray)
    {
        $imported = 0;
        $skipped = 0;

        try {

            foreach ($itemArray as $item) {

                if ($this->partnerFeedLink->isAtom()) {
                    $itemData = $this->buildFromAtom($item);
                } else {
                    $itemData = $this->buildFromRss($item);
                }
                try {
                    $this->validateItem($itemData);
                    $logInfo = sprintf('Importing: %s - %s', $itemData['item_date'], trim($itemData['item_url']));
                    $this->logger->info($logInfo);
                    $this->processItem($itemData);
                    $imported++;
                } catch (AlreadyImported $e) {
                    //$this->logger->info($e->getMessage());
                    $skipped++;
                    continue;
                } catch (HistoricEntry $e) {
                    //$this->logger->info($e->getMessage());
                    $skipped++;
                    continue;
                } catch (FeedUrlPrefixNotMatched $e) {
                    //$this->logger->info($e->getMessage());
                    $skipped++;
                    continue;
                } catch (TitleRuleNotMatched $e) {
                    //$this->logger->info($e->getMessage());
                    $skipped++;
                    continue;
                }

            }

        } catch (\Exception $e) {

            $this->logger->error('Got error: '.$e->getMessage());
            $this->recordFailure($e->getMessage(), FeedRunOutcome::IMPORT_ERROR);
            return null;

        }

        return ['imported' => $imported, 'skipped' => $skipped];
    }

    public function cleanUpTitle($title)
    {
        $itemTitle = $title;
        $itemTitle = str_replace('<![CDATA[', '', $itemTitle);
        $itemTitle = str_replace(']]>', '', $itemTitle);
        $itemTitle = str_replace("\r", '', $itemTitle);
        $itemTitle = str_replace("\n", '', $itemTitle);

        // Invisible characters silently break title match rules: the rules run without the /u
        // modifier, so \s does not match a multibyte non-breaking space and the trailing
        // character stops the anchored pattern matching at all. Normalise them here rather
        // than making every rule account for them.
        $itemTitle = str_replace(
            ["\xc2\xa0", "\xe2\x80\x8b", "\xef\xbb\xbf"],  // nbsp, zero-width space, BOM
            [' ', '', ''],
            $itemTitle
        );

        return trim($itemTitle);
    }

    public function cleanUpUrl($url)
    {
        return $this->urlStripUtm->clean($url);
    }

    public function buildFromAtom($item)
    {
        $itemData = [];

        // Title
        $itemData['item_title'] = $item['title'];

        // URL
        $itemUrl = null;
        $feedItemLinks = $item['link'];
        foreach ($feedItemLinks as $itemLinkTemp) {
            $itemLinkTempData = $itemLinkTemp['@attributes'];
            if ($itemLinkTempData['rel'] == 'alternate') {
                $itemUrl = $itemLinkTempData['href'];
                break;
            }
        }
        if ($itemUrl != null) {
            $itemData['item_url'] = $itemUrl;
        }

        // Date
        $itemDateModel = new Carbon($item['published']);
        $itemDate = $itemDateModel->format('Y-m-d H:i:s');
        $itemData['item_date'] = $itemDate;

        return $itemData;
    }

    public function buildFromRss($item)
    {
        if ($this->partnerFeedLink->isParseAsObjects()) {

            // Object mode used to skip cleanUpTitle entirely. SimpleXML already resolves CDATA,
            // but the whitespace and invisible-character normalisation still applies.
            $itemTitle = $this->cleanUpTitle((string) $item->title);
            $itemUrl = $item->link;

            $pubDate = $item->pubDate;
            $pubDateModel = new Carbon($pubDate);

            if (property_exists($item, 'score')) {
                $itemRating = $item->score;
            } elseif (property_exists($item, 'note')) {
                $itemRating = $item->note;
            } else {
                $itemRating = null;
            }

        } else {

            $itemTitle = $this->cleanUpTitle($item['title']);
            $itemUrl = $item['link'];

            $pubDate = $item['pubDate'];
            $pubDateModel = new Carbon($pubDate);

            if (array_key_exists('score', $item)) {
                $itemRating = $item['score'];
            } elseif (array_key_exists('note', $item)) {
                $itemRating = $item['note'];
            } else {
                $itemRating = null;
            }

        }

        $itemData['item_title'] = $itemTitle;
        $itemData['item_date'] = $pubDateModel->format('Y-m-d H:i:s');
        if (!is_null($itemRating)) {
            $itemData['item_rating'] = $itemRating;
        }

        $itemData['item_url'] = $this->cleanUpUrl($itemUrl);

        return $itemData;
    }

    public function isHistoric($itemDate)
    {
        // If the review date is older than 30 days from today, it's history!
        if (date('Y-m-d', strtotime('-30 days')) > $itemDate) {
            return true;
        } else {
            return false;
        }
    }

    public function validateItem($item)
    {
        $itemTitle = $item['item_title'];
        $itemUrl = $item['item_url'];
        $itemDate = $item['item_date'];

        // Check if it's already been imported
        $dbExistingItem = $this->repoReviewDraft->getByItemUrl($itemUrl);
        if ($dbExistingItem) {
            throw new AlreadyImported('Already imported: ' . $itemUrl);
        }

        // Check that it's not a historic review
        if ($this->isHistoric($itemDate) && !$this->partnerFeedLink->allowHistoric()) {
            throw new HistoricEntry('Skipping historic review: '.$itemUrl.' - Date: '.$itemDate);
        }

        // Check if a feed URL prefix is set, and if so, compare it
        $feedUrlPrefix = $this->partnerFeedLink->feed_url_prefix;
        if ($feedUrlPrefix) {
            $fullPrefix = $this->reviewSite->website_url.$feedUrlPrefix;
            if (!str_starts_with($itemUrl, $fullPrefix)) {
                throw new FeedUrlPrefixNotMatched('Does not match feed URL prefix: '.$itemUrl.' - Date: '.$itemDate);
            }
        }

        // Special rules for Digitally Downloaded
        if ($this->reviewSite->name == 'Digitally Downloaded') {

            $serviceTitleMatch = new GameTitleMatch();

            $titleMatchRulePattern = $this->partnerFeedLink->title_match_rule_pattern;
            $titleMatchIndex = $this->partnerFeedLink->title_match_rule_index;

            if ($titleMatchRulePattern && ($titleMatchIndex != null)) {

                // New method
                $serviceTitleMatch->setMatchRule($titleMatchRulePattern);
                $serviceTitleMatch->prepareMatchRule();
                $serviceTitleMatch->setMatchIndex($titleMatchIndex);
                $parsedTitle = $serviceTitleMatch->generate($itemTitle);

                // Can we find a game from this title?
                // NB. If there's no match, we'll skip this item altogether
                if (!$parsedTitle) {
                    throw new TitleRuleNotMatched('Does not match title rule: '.$itemUrl);
                }

            }
        }
    }

    public function processItem($item)
    {
        if (array_key_exists('item_title', $item)) {
            $itemTitle = $item['item_title'];
        } else {
            throw new \Exception('Fatal error: Required mapping item_title not found.');
        }
        if (array_key_exists('item_url', $item)) {
            $itemUrl = $item['item_url'];
        } else {
            throw new \Exception('Fatal error: Required mapping item_url not found.');
        }
        if (array_key_exists('item_date', $item)) {
            $itemDate = date('Y-m-d', strtotime($item['item_date']));
        } else {
            throw new \Exception('Fatal error: Required mapping item_date not found.');
        }
        if (array_key_exists('item_rating', $item)) {
            $itemRating = $item['item_rating'];
        } else {
            $itemRating = null;
        }

        $reviewDraft = [
            'site_id' => $this->reviewSite->id,
            'feed_link_id' => $this->partnerFeedLink->id,
            'item_title' => $itemTitle,
            'item_url' => $itemUrl,
            'item_date' => $itemDate,
            'item_rating' => $itemRating,
        ];

        // Only auto-match if exactly one game has this title.
        // If multiple exist (same title on different consoles), leave for manual review.
        // A console-specific feed only considers games on its own console.
        $games = $this->repoGame->getAllByTitle($itemTitle, $this->partnerFeedLink->console_id);
        if ($games->count() === 1) {
            $reviewDraft['game_id'] = $games->first()->id;
            $reviewDraft['parse_status'] = ReviewDraft::PARSE_STATUS_AUTO_MATCHED;
        }

        $reviewDraftBuilder = new ReviewDraftBuilder();
        $reviewDraftDirector = new ReviewDraftDirector($reviewDraftBuilder);

        $reviewDraftDirector->buildNewFeed($reviewDraft);
        $reviewDraftDirector->save();

        return $reviewDraftDirector->getReviewDraft();
    }
}