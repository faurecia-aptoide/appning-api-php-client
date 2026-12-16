<?php
/*
 * Copyright © 2026 Appning Lda.
 *
 * Licensed under the Apache License, Version 2.0 (the "License");
 * you may not use this file except in compliance with the License.
 * You may obtain a copy of the License at
 *
 *     http://www.apache.org/licenses/LICENSE-2.0
 *
 * Unless required by applicable law or agreed to in writing, software
 * distributed under the License is distributed on an "AS IS" BASIS,
 * WITHOUT WARRANTIES OR CONDITIONS OF ANY KIND, either express or implied.
 * See the License for the specific language governing permissions and
 * limitations under the License.
 */

namespace Appning\Tests\Service;

use Appning\Client;
use Appning\Exception as AppningException;
use Appning\Service\AndroidPublisher\AndroidPublisher;
use Firebase\JWT\JWT;
use Firebase\JWT\Key;
use GuzzleHttp\Client as GuzzleClient;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Psr7\Response;
use PHPUnit\Framework\TestCase;

class AndroidPublisherTest extends TestCase
{
    private const BATCH_UPDATE = '/androidpublisher/v3/applications/com.example.app/oneTimeProducts:batchUpdate';

    /** @var string */
    private static $privateKey;

    /** @var string */
    private static $publicKey;

    /** @var MockHandler Takes the place of the network, so it sees each request as it is sent. */
    private $network;

    public static function setUpBeforeClass(): void
    {
        $key = openssl_pkey_new(['private_key_bits' => 2048, 'private_key_type' => OPENSSL_KEYTYPE_RSA]);
        openssl_pkey_export($key, self::$privateKey);
        self::$publicKey = openssl_pkey_get_details($key)['key'];
    }

    public function testDefaultEndpoint()
    {
        $service = new AndroidPublisher($this->client());
        $service->monetization_onetimeproducts->batchUpdate('com.example.app', ['requests' => []]);

        $this->assertSame(
            'https://product.faa.faurecia-aptoide.com/api/8.20250801' . self::BATCH_UPDATE,
            (string) $this->network->getLastRequest()->getUri()
        );
    }

    /**
     * @dataProvider endpoints
     */
    public function testCustomEndpoint($endpoint)
    {
        $service = new AndroidPublisher($this->client(), $endpoint);
        $service->monetization_onetimeproducts->batchUpdate('com.example.app', ['requests' => []]);

        $this->assertSame(
            'https://api.example.com/api/8.20250801' . self::BATCH_UPDATE,
            (string) $this->network->getLastRequest()->getUri()
        );
    }

    public function endpoints()
    {
        return [
            'without a slash at the end' => ['https://api.example.com/api/8.20250801'],
            'with a slash at the end' => ['https://api.example.com/api/8.20250801/'],
        ];
    }

    public function testBatchUpdateSendsTheBodyAndAServiceAccountToken()
    {
        $body = ['requests' => [['updateMask' => 'listings']]];
        $service = new AndroidPublisher($this->client());
        $response = $service->monetization_onetimeproducts->batchUpdate('com.example.app', $body);

        $this->assertSame('{"oneTimeProducts":[]}', (string) $response->getBody());

        $request = $this->network->getLastRequest();
        $this->assertSame('POST', $request->getMethod());
        $this->assertSame($body, json_decode((string) $request->getBody(), true));

        $header = $request->getHeaderLine('Authorization');
        $this->assertStringStartsWith('Bearer ', $header);
        $claims = JWT::decode(substr($header, 7), new Key(self::$publicKey, 'RS256'));
        $this->assertSame('client-1', $claims->iss);
        $this->assertSame('client-1', $claims->sub);
    }

    /**
     * The third argument holds optional parameters, as in google/apiclient-services. Token claims
     * cannot be passed: they must fail, not be ignored.
     */
    public function testTokenClaimsAreRefused()
    {
        $service = new AndroidPublisher($this->client());

        $this->expectException(AppningException::class);
        $this->expectExceptionMessage("unknown parameter: 'iss'");
        $service->monetization_onetimeproducts->batchUpdate('com.example.app', ['requests' => []], ['iss' => 'other']);
    }

    public function testOptionalParameters()
    {
        $service = new AndroidPublisher($this->client());
        $service->monetization_onetimeproducts->batchUpdate('com.example.app', ['requests' => []], ['fields' => 'oneTimeProducts']);

        $this->assertSame('fields=oneTimeProducts', $this->network->getLastRequest()->getUri()->getQuery());
    }

    public function testPackageNameIsRequired()
    {
        $service = new AndroidPublisher($this->client());

        $this->expectException(AppningException::class);
        $this->expectExceptionMessage('packageName is required');
        $service->monetization_onetimeproducts->batchUpdate('', ['requests' => []]);
    }

    public function testServiceAccountIsRequired()
    {
        $service = new AndroidPublisher(new Client());

        $this->expectException(AppningException::class);
        $this->expectExceptionMessage('JWT Bearer credentials are required');
        $service->monetization_onetimeproducts->batchUpdate('com.example.app', ['requests' => []]);
    }

    /**
     * @dataProvider documents
     */
    public function testEveryClassInTheDocumentsExists($file)
    {
        $text = file_get_contents(__DIR__ . '/../../../' . $file);
        preg_match_all('/^use ([\w\\\\]+)(?: as \w+)?;|new ((?:Appning|Google)\\\\[\w\\\\]+)\(/m', $text, $found);
        $classes = array_filter(array_merge($found[1], $found[2]));

        $this->assertNotEmpty($classes);
        foreach ($classes as $class) {
            $this->assertTrue(class_exists($class), "$file names the class $class, which does not exist");
        }
    }

    public function documents()
    {
        return [
            ['README.md'],
            ['docs/start.md'],
            ['docs/oauth-server.md'],
            ['examples/androidpublisher-batch-update.php'],
        ];
    }

    private function client()
    {
        $this->network = new MockHandler([new Response(200, [], '{"oneTimeProducts":[]}')]);

        $client = new Client();
        $client->setJwtBearerAuthConfig([
            'kid' => 'key-1',
            'privateKeyPem' => self::$privateKey,
            'clientId' => 'client-1',
        ]);
        $client->setHttpClient(new GuzzleClient(['handler' => HandlerStack::create($this->network)]));

        return $client;
    }
}
