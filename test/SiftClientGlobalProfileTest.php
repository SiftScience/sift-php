<?php
namespace SiftScience\Test;

use PHPUnit\Framework\TestCase;
use SiftClient;
use SiftRequest;
use SiftResponse;

class SiftClientGlobalProfileTest extends TestCase
{
    private static $ACCOUNT_ID = "000000000000000000000000";
    private static $BASE = "https://api.sift.com/v3/accounts/000000000000000000000000/global_profile";

    private $client;

    protected function setUp(): void
    {
        $this->client = new SiftClient([
            "api_key" => "agreatsuccess",
            "account_id" => self::$ACCOUNT_ID,
        ]);
    }

    protected function tearDown(): void
    {
        SiftRequest::clearMockResponse();
    }

    private function mock($url, $method, $json, $httpStatus = 200)
    {
        SiftRequest::setMockResponse($url, $method, new SiftResponse($json, $httpStatus, null));
    }

    private function buildBody($email, $phone)
    {
        $method = new \ReflectionMethod(SiftClient::class, 'buildGlobalProfileLookupBody');
        $method->setAccessible(true);
        return $method->invoke($this->client, $email, $phone);
    }

    private static function fullResponse()
    {
        return '{"status":0,"lookback_months":12,'
            . '"profile_summary":{"identity_found":true,"has_links":true,"link_count":2,'
            . '"linked_accounts_count_per_industry":{"ecommerce":2}},'
            . '"identity_age":{"oldest_account_age_timestamp":1500000000,'
            . '"newest_account_age_timestamp":1600000000,"average_account_age_timestamp":1550000000},'
            . '"user_decisions":{"total":3,"blocked":1,"watched":1,"accepted":1,"manual":1,"auto":2,'
            . '"last_type":"BLOCK","last_timestamp":1600000001},'
            . '"chargebacks":{"total":1,"fraudulent":1,"other":0,"last_timestamp":1,"last_fraudulent_timestamp":1},'
            . '"orders":{"total":5,"blocked":1,"watched":1,"accepted":3,"last_timestamp":2,"last_blocked_timestamp":2},'
            . '"transactions":{"total":4,"failed_fraud":1,"failed_other":1,"successful":2,'
            . '"last_timestamp":3,"last_failed_fraud_timestamp":3},'
            . '"locations":{"unique_billing_addresses":1,"unique_shipping_addresses":2,'
            . '"distinct_countries_count":1,"distinct_regions_count":1,'
            . '"location_connected_accounts":[{"city":"Phoenix","region":"AZ","country":"US"}]},'
            . '"future_field":"ignored"}';
    }

    public function testGetGlobalProfile()
    {
        $this->mock(self::$BASE . "/users/user_1", SiftRequest::GET, self::fullResponse());
        $response = $this->client->getGlobalProfile("user_1");
        $this->assertTrue($response->isOk());
        $this->assertEquals(0, $response->body['status']);
        $this->assertTrue($response->body['profile_summary']['identity_found']);
        $this->assertEquals(1600000001, $response->body['user_decisions']['last_timestamp']);
        $this->assertEquals("Phoenix", $response->body['locations']['location_connected_accounts'][0]['city']);
    }

    public function testGetGlobalProfileEncodesPathSegments()
    {
        $this->mock(self::$BASE . "/users/a%2Fb%20c%3F", SiftRequest::GET, '{"status":0}');
        $this->assertNotNull($this->client->getGlobalProfile("a/b c?"));

        $this->mock(
            "https://api.sift.com/v3/accounts/acct%2F1/global_profile/users/u",
            SiftRequest::GET,
            '{"status":0}'
        );
        $this->assertNotNull($this->client->getGlobalProfile("u", ["account_id" => "acct/1"]));
    }

    public function testGetGlobalProfileSendsQueryParamsOnlyWhenSet()
    {
        $url = self::$BASE . "/users/u1";
        $this->mock($url . "?global_only=true", SiftRequest::GET, '{"status":0}');
        $this->assertNotNull($this->client->getGlobalProfile("u1", ["global_only" => true]));

        $this->mock($url . "?include_own_data=false", SiftRequest::GET, '{"status":0}');
        $this->assertNotNull($this->client->getGlobalProfile("u1", ["include_own_data" => false]));

        $this->mock($url . "?global_only=false&include_own_data=true", SiftRequest::GET, '{"status":0}');
        $this->assertNotNull($this->client->getGlobalProfile(
            "u1",
            ["include_own_data" => true, "global_only" => false]
        ));

        // Nothing set: bare URL, no query string.
        $this->mock($url, SiftRequest::GET, '{"status":0}');
        $this->assertNotNull($this->client->getGlobalProfile("u1"));
    }

    public function blankUserIds()
    {
        return [[null], [""], ["   "], [123]];
    }

    /** @dataProvider blankUserIds */
    public function testGetGlobalProfileRejectsBlankUserId($userId)
    {
        $this->expectException("InvalidArgumentException");
        $this->client->getGlobalProfile($userId);
    }

    public function testGetGlobalProfileIdentityNotFound()
    {
        $this->mock(
            self::$BASE . "/users/u1",
            SiftRequest::GET,
            '{"status":0,"profile_summary":{"identity_found":false,"has_links":false,"link_count":0,'
            . '"linked_accounts_count_per_industry":{}},"identity_age":null,"user_decisions":null,'
            . '"chargebacks":null,"orders":null,"transactions":null,"locations":null}'
        );
        $response = $this->client->getGlobalProfile("u1");
        $this->assertTrue($response->isOk());
        $this->assertFalse($response->body['profile_summary']['identity_found']);
        foreach (['identity_age', 'user_decisions', 'chargebacks', 'orders', 'transactions', 'locations'] as $k) {
            $this->assertArrayHasKey($k, $response->body);
            $this->assertNull($response->body[$k]);
        }
    }

    public function testErrorBodyIsVisible()
    {
        $this->mock(
            self::$BASE . "/users/u1",
            SiftRequest::GET,
            '{"status":53,"error_message":"no permission","error_code":"PERMISSION_DENIED"}',
            400
        );
        $response = $this->client->getGlobalProfile("u1");
        $this->assertFalse($response->isOk());
        $this->assertEquals(400, $response->httpStatusCode);
        $this->assertEquals(53, $response->apiStatus);
        $this->assertEquals("no permission", $response->apiErrorMessage);
        $this->assertEquals("PERMISSION_DENIED", $response->body['error_code']);
    }

    public function testLookupGlobalProfile()
    {
        $this->mock(self::$BASE . "/lookup", SiftRequest::POST, self::fullResponse());
        $response = $this->client->lookupGlobalProfile("buyer@example.com", "+14806918794");
        $this->assertTrue($response->isOk());
        $this->assertEquals(12, $response->body['lookback_months']);
    }

    public function testLookupGlobalProfileEmailOnly()
    {
        $this->mock(self::$BASE . "/lookup", SiftRequest::POST, '{"status":0}');
        $this->assertTrue($this->client->lookupGlobalProfile("buyer@example.com")->isOk());
    }

    public function testLookupGlobalProfileGlobalOnly()
    {
        $this->mock(self::$BASE . "/lookup?global_only=true", SiftRequest::POST, '{"status":0}');
        $this->assertNotNull($this->client->lookupGlobalProfile("a@b.co", null, ["global_only" => true]));

        $this->mock(self::$BASE . "/lookup?global_only=false", SiftRequest::POST, '{"status":0}');
        $this->assertNotNull($this->client->lookupGlobalProfile("a@b.co", null, ["global_only" => false]));
    }

    public function testLookupEncodesAccountId()
    {
        $this->mock(
            "https://api.sift.com/v3/accounts/acct%2F1/global_profile/lookup",
            SiftRequest::POST,
            '{"status":0}'
        );
        $this->assertNotNull($this->client->lookupGlobalProfile("a@b.co", null, ["account_id" => "acct/1"]));
    }

    public function testNonBooleanFlagsRejected()
    {
        $this->expectException("InvalidArgumentException");
        $this->client->getGlobalProfile("u1", ["global_only" => "false"]);
    }

    public function testLookupRejectsUnknownOption()
    {
        $this->expectException("InvalidArgumentException");
        $this->client->lookupGlobalProfile("a@b.co", null, ["include_own_data" => true]);
    }

    public function testLookupBodyShape()
    {
        $this->assertSame(["email" => "a@b.co"], $this->buildBody("a@b.co", null));
        $this->assertSame(["email" => "a@b.co"], $this->buildBody("a@b.co", ""));
        $this->assertSame(["email" => "a@b.co"], $this->buildBody("a@b.co", "   "));
        $this->assertSame(["email" => "a@b.co"], $this->buildBody("  a@b.co  ", null));
        $this->assertSame(
            '{"email":"a@b.co","phone":"+14806918794"}',
            json_encode($this->buildBody("a@b.co", "+14806918794"))
        );
        $this->assertSame('{"email":"a@b.co"}', json_encode($this->buildBody("a@b.co", null)));
    }

    public function testLookupEmailLengthBoundary()
    {
        $ok = str_repeat("a", 308) . "@example.com"; // 320 chars
        $this->assertSame(320, strlen($ok));
        $this->assertSame(["email" => $ok], $this->buildBody($ok, null));
        $this->assertSame(["email" => $ok], $this->buildBody("  " . $ok . "  ", null));
    }

    public function invalidEmails()
    {
        return [
            "null" => [null],
            "empty" => [""],
            "whitespace" => ["   \t "],
            "321 chars" => [str_repeat("a", 309) . "@example.com"],
            "non-string" => [42],
        ];
    }

    /** @dataProvider invalidEmails */
    public function testLookupRejectsInvalidEmail($email)
    {
        $this->expectException("InvalidArgumentException");
        $this->client->lookupGlobalProfile($email, "+14806918794");
    }

    public function testLookupPhoneOnlyIsInvalid()
    {
        $this->expectException("InvalidArgumentException");
        $this->client->lookupGlobalProfile(null, "+14806918794");
    }

    public function testPhoneIsStrippedToE164()
    {
        $this->assertSame("+14806918794", $this->buildBody("a@b.co", "+1 (480) 691-8794")['phone']);
        $this->assertSame("+442071838750", $this->buildBody("a@b.co", "+44 20.7183.8750")['phone']);
        $this->assertSame("+61291234567", $this->buildBody("a@b.co", " +61 2 9123 4567 ")['phone']);
        $this->assertSame("+12345678", $this->buildBody("a@b.co", "+12345678")['phone']); // 8 digits
        $this->assertSame("+123456789012345", $this->buildBody("a@b.co", "+123456789012345")['phone']); // 15
    }

    public function invalidPhones()
    {
        return [
            "no plus" => ["14806918794"],
            "national format" => ["(480) 691-8794"],
            "00 prefix" => ["001 480 691 8794"],
            "too short" => ["+1234567"],
            "too long" => ["+1234567890123456"],
            "leading +0" => ["+0123456789"],
            "letters" => ["+1480691ABCD"],
            "plus in middle" => ["1+4806918794"],
            "non-string" => [14806918794],
        ];
    }

    /** @dataProvider invalidPhones */
    public function testLookupRejectsInvalidPhone($phone)
    {
        $this->expectException("InvalidArgumentException");
        $this->expectExceptionMessage("E.164");
        $this->client->lookupGlobalProfile("a@b.co", $phone);
    }

    public function testLookupErrorBodyIsVisible()
    {
        $this->mock(
            self::$BASE . "/lookup",
            SiftRequest::POST,
            '{"status":55,"error_message":"bad","error_code":"INVALID_PARAMETER"}',
            400
        );
        $response = $this->client->lookupGlobalProfile("a@b.co");
        $this->assertFalse($response->isOk());
        $this->assertEquals(55, $response->apiStatus);
    }
}
