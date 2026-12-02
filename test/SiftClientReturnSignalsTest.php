<?php
namespace SiftScience\Test;

use PHPUnit\Framework\TestCase;
use SiftClient;
use SiftRequest;
use SiftResponse;

class SiftClientReturnSignalsTest extends TestCase {
    private $client;
    private $properties;

    protected function setUp(): void {
        $this->client = new SiftClient(['api_key' => 'agreatsuccess']);
        $this->properties = ['$user_id' => 'u1', '$order_id' => 'o1'];
    }

    protected function tearDown(): void {
        SiftRequest::clearMockResponse();
    }

    private function trackExpecting($query, $opts, $body = '{"status": 0, "error_message": "OK"}') {
        // The mock only matches the exact URL, so a wrong query makes the call fail.
        SiftRequest::setMockResponse(
            'https://api.sift.com/v205/events' . $query,
            SiftRequest::POST,
            new SiftResponse($body, 200, null)
        );
        return $this->client->track('$create_order', $this->properties, $opts);
    }

    public function testAbsentWhenNotSetOrEmpty(): void {
        $this->assertTrue($this->trackExpecting('', [])->isOk());
        $this->assertTrue($this->trackExpecting('', ['return_signals' => []])->isOk());
    }

    public function testAbsentWhenAllEntriesCleanedAway(): void {
        $this->assertTrue($this->trackExpecting('', ['return_signals' => [null, '', '   ', 5]])->isOk());
    }

    public function testSingleSignal(): void {
        $this->assertTrue($this->trackExpecting('?return_signals=country', ['return_signals' => ['country']])->isOk());
    }

    public function testSeveralSignalsEncodedAndOrdered(): void {
        $r = $this->trackExpecting(
            '?return_signals=ip_network%2Ccountry%2Caccount_age_days',
            ['return_signals' => ['ip_network', 'country', 'account_age_days']]
        );
        $this->assertTrue($r->isOk());
    }

    public function testCleaning(): void {
        $r = $this->trackExpecting(
            '?return_signals=country%2Cip_network',
            ['return_signals' => [' country ', null, '', 'ip_network', 'country', '  ', 'ip_network ']]
        );
        $this->assertTrue($r->isOk());
    }

    public function testSixteenAliasesSentUnchanged(): void {
        $aliases = [];
        for ($i = 1; $i <= 16; $i++) {
            $aliases[] = 'alias_' . $i;
        }
        $r = $this->trackExpecting('?return_signals=' . urlencode(implode(',', $aliases)), ['return_signals' => $aliases]);
        $this->assertTrue($r->isOk());
    }

    public function testComposesWithOtherOptions(): void {
        $r = $this->trackExpecting(
            '?return_score=true&return_workflow_status=true&return_route_info=true'
                . '&abuse_types=payment_abuse%2Caccount_takeover&return_signals=country%2Cip_network&fields=SCORE_PERCENTILES',
            [
                'return_score' => true,
                'return_workflow_status' => true,
                'return_route_info' => true,
                'abuse_types' => ['payment_abuse', 'account_takeover'],
                'return_signals' => ['country', 'ip_network'],
                'include_score_percentiles' => true,
            ]
        );
        $this->assertTrue($r->isOk());
    }

    public function testResponseWithSignalsAndErrors(): void {
        $r = $this->trackExpecting('?return_score=true&return_signals=country%2Cip_network%2Caccount_age_days%2Cbogus', [
            'return_score' => true,
            'return_signals' => ['country', 'ip_network', 'account_age_days', 'bogus'],
        ], '{"status": 0, "error_message": "OK", "score_response": {"status": 0,
            "signals": {"country": "US", "ip_network": null, "account_age_days": "412.0"},
            "signal_errors": {"bogus": "SOME_FUTURE_ERROR"}}}');
        $sr = $r->body['score_response'];
        $this->assertSame('US', $sr['signals']['country']);
        $this->assertSame('412.0', $sr['signals']['account_age_days']);
        $this->assertArrayHasKey('ip_network', $sr['signals']);
        $this->assertNull($sr['signals']['ip_network']);
        $this->assertSame('SOME_FUTURE_ERROR', $sr['signal_errors']['bogus']);
    }

    public function testResponseWithoutSignals(): void {
        $r = $this->trackExpecting('?return_score=true', ['return_score' => true],
            '{"status": 0, "error_message": "OK", "score_response": {"status": 0}}');
        $this->assertArrayNotHasKey('signals', $r->body['score_response']);
        $this->assertArrayNotHasKey('signal_errors', $r->body['score_response']);
    }

    public function testResponseWithOnlySignalErrors(): void {
        $r = $this->trackExpecting('?return_score=true&return_signals=nope', [
            'return_score' => true, 'return_signals' => ['nope'],
        ], '{"status": 0, "error_message": "OK", "score_response": {"status": 0,
            "signal_errors": {"nope": "INVALID_SIGNAL"}}}');
        $this->assertArrayNotHasKey('signals', $r->body['score_response']);
        $this->assertSame('INVALID_SIGNAL', $r->body['score_response']['signal_errors']['nope']);
    }
}
