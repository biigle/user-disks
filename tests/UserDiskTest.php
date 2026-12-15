<?php

namespace Biigle\Tests\Modules\UserDisks;

use Biigle\Modules\UserDisks\UserDisk;
use Biigle\Tests\UserTest;
use Exception;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use ModelTestCase;

class UserDiskTest extends ModelTestCase
{
    /**
     * The model class this class will test.
     */
    protected static $modelClass = UserDisk::class;

    public function testAttributes()
    {
        $this->assertNotNull($this->model->type);
        $this->assertNotNull($this->model->name);
        $this->assertNotNull($this->model->options);
        $this->assertNotNull($this->model->user);
        $this->assertNotNull($this->model->created_at);
        $this->assertNotNull($this->model->updated_at);
    }

    public function testEncryptOptions()
    {
        $options = [
            'id' => 'abcde',
            'secret' => 'fghij',
        ];
        $this->model->options = $options;
        $attributes = $this->model->getAttributes();
        $this->assertEquals($options, json_decode(Crypt::decryptString($attributes['options']), true));
    }

    public function testGetConfigTemplate()
    {
        $template = [
            'driver' => 'local',
            'key' => 'value',
        ];
        config(['user_disks.templates.test' => $template]);

        $this->assertEquals($template, UserDisk::getConfigTemplate('test'));
    }

    public function testGetConfig()
    {
        $template = [
            'driver' => 'local',
            'key' => 'value',
        ];
        config(['user_disks.templates.test' => $template]);

        $disk = UserDisk::factory()->make([
            'type' => 'test',
            'options' => [
                'key' => 'abc',
            ],
        ]);

        $expect = [
            'driver' => 'local',
            'key' => 'abc',
            'read-only' => true,
        ];

        $this->assertEquals($expect, $disk->getConfig());
    }

    public function testGetConfigReadOnly()
    {
        $template = [
            'driver' => 'local',
            'read-only' => false,
        ];
        config(['user_disks.templates.test' => $template]);

        $disk = UserDisk::factory()->make([
            'type' => 'test',
            'options' => [
                'read-only' => false,
            ],
        ]);

        $expect = [
            'driver' => 'local',
            'read-only' => true,
        ];

        $this->assertEquals($expect, $disk->getConfig());
    }

    public function testGetS3Config()
    {
        $disk = UserDisk::factory()->make([
            'type' => 's3',
            'options' => [
                'key' => 'abc',
                'secret' => 'efg',
                'bucket' => 'bucket',
                'endpoint' => 'https://bucket.s3.example.com',
            ],
        ]);

        $expect = [
            'driver' => 's3',
            'key' => 'abc',
            'secret' => 'efg',
            'bucket' => 'bucket',
            'endpoint' => 'https://bucket.s3.example.com',
            'stream_reads' => true,
            'http' => [
                'connect_timeout' => 5,
            ],
            'throw' => true,
            'read-only' => true,
            'bucket_endpoint' => true,
            'region' => 'us-east-1',
        ];

        $this->assertEquals($expect, $disk->getConfig());
    }

    public function testGetAzureConfig()
    {
        $disk = UserDisk::factory()->make([
            'type' => 'azure',
            'options' => [
                'name' => 'account-name',
                'key' => 'account-key',
                'container' => 'container-name',
                'connection_string' => 'DefaultEndpointsProtocol=https;BlobEndpoint=https://mytest.blob.core.windows.net;SharedAccessSignature=sv=2025-07-05&spr=https&st=2025-11-26T16%3A59%3A32Z&se=2026-11-27T16%3A59%3A00Z&sr=c&sp=rl&sig=123412431234%3D',
            ],
        ]);

        $expect = [
            'driver' => 'azure-storage-blob',
            'name' => 'account-name',
            'key' => 'account-key',
            'container' => 'container-name',
            'read-only' => true,
            'use_direct_public_url' => true,
            'connection_string' => 'DefaultEndpointsProtocol=https;BlobEndpoint=https://mytest.blob.core.windows.net;SharedAccessSignature=sv=2025-07-05&spr=https&st=2025-11-26T16%3A59%3A32Z&se=2026-11-27T16%3A59%3A00Z&sr=c&sp=rl&sig=123412431234%3D',
        ];

        $this->assertEquals($expect, $disk->getConfig());
    }

    public function testGetConfigTemplateDoesNotExist()
    {
        $this->expectException(\TypeError::class);
        $this->model->type = 'test';
        $this->model->getConfig();
    }

    public function testGetStoreValidationRules()
    {
        $rules = [
            'secret' => 'required',
            'key' => 'required',
        ];
        config(['user_disks.store_validation.test' => $rules]);

        $this->assertEquals($rules, UserDisk::getStoreValidationRules('test'));
    }

    public function testGetStoreValidationRulesS3()
    {
        $this->assertNotEmpty(UserDisk::getStoreValidationRules('s3'));
    }

    public function testGetStoreValidationRulesAzure()
    {
        $this->assertNotEmpty(UserDisk::getStoreValidationRules('azure'));
    }

    public function testGetUpdateValidationRules()
    {
        $rules = [
            'secret' => 'required',
            'key' => 'required',
        ];
        config(['user_disks.update_validation.test' => $rules]);

        $this->assertEquals($rules, UserDisk::getUpdateValidationRules('test'));
    }

    public function testGetUpdateValidationRulesS3()
    {
        $this->assertNotEmpty(UserDisk::getUpdateValidationRules('s3'));
    }

    public function testGetUpdateValidationRulesAzure()
    {
        $this->assertNotEmpty(UserDisk::getUpdateValidationRules('azure'));
    }

    public function testIsAboutToExpire()
    {
        config(['user_disks.about_to_expire_weeks' => 4]);
        $this->model->expires_at = now()->addWeeks(5);
        $this->assertFalse($this->model->isAboutToExpire());
        $this->model->expires_at = now()->addWeeks(3);
        $this->assertTrue($this->model->isAboutToExpire());
    }

    public function testExtend()
    {
        config(['user_disks.expires_months' => 2]);
        $time = $this->model->expires_at;
        $this->model->extend();
        $this->assertNotEquals($time->toDateTimeString(), $this->model->expires_at->toDateTimeString());
    }

    public function testExtendDCache()
    {
        config(['user_disks.expires_months' => 2]);
        $disk = UserDisk::factory()->create([
            'type' => 'dcache',
            'expires_at' => now()->addWeek(),
        ]);
        $time = $disk->expires_at;
        $disk->extend();
        $this->assertEquals($time->toDateTimeString(), $disk->fresh()->expires_at->toDateTimeString());
    }

    public function testGetHaaiRefreshTokenExpiresAt()
    {
        config([
            'services.haai.client_id' => 'haai-client-id',
            'services.haai.client_secret' => 'haai-client-secret',
        ]);

        $exp = now()->addDays(90)->getTimestamp();

        Http::fake([
            'login.helmholtz.de/oauth2/introspect' => Http::response([
                'active' => true,
                'exp' => $exp,
            ], 200),
        ]);

        $expiresAt = UserDisk::getHaaiRefreshTokenExpiresAt('refresh-token');
        $this->assertEquals($exp, $expiresAt->getTimestamp());

        Http::assertSent(function ($request) {
            return $request->url() === config('user_disks.dcache-token-exchange.helmholtz_introspection_endpoint')
                && $request['token'] === 'refresh-token'
                && $request['token_type_hint'] === 'refresh_token'
                && $request->hasHeader('Authorization', 'Basic '.base64_encode('haai-client-id:haai-client-secret'));
        });
    }

    public function testGetHaaiRefreshTokenExpiresAtHttpError()
    {
        config(['user_disks.dcache-token-exchange.haai_refresh_token_lifetime_days' => 30]);
        $this->freezeTime();

        Http::fake([
            'login.helmholtz.de/oauth2/introspect' => Http::response(['error' => 'server_error'], 500),
        ]);

        Log::shouldReceive('warning')->once();

        $expiresAt = UserDisk::getHaaiRefreshTokenExpiresAt('refresh-token');
        $this->assertEquals(now()->addDays(30)->getTimestamp(), $expiresAt->getTimestamp());
    }

    public function testGetHaaiRefreshTokenExpiresAtNoExp()
    {
        config(['user_disks.dcache-token-exchange.haai_refresh_token_lifetime_days' => 30]);
        $this->freezeTime();

        Http::fake([
            'login.helmholtz.de/oauth2/introspect' => Http::response(['active' => true], 200),
        ]);

        $expiresAt = UserDisk::getHaaiRefreshTokenExpiresAt('refresh-token');
        $this->assertEquals(now()->addDays(30)->getTimestamp(), $expiresAt->getTimestamp());
    }

    public function testGetHaaiRefreshTokenExpiresAtInactive()
    {
        Http::fake([
            'login.helmholtz.de/oauth2/introspect' => Http::response(['active' => false], 200),
        ]);

        $this->expectException(Exception::class);
        UserDisk::getHaaiRefreshTokenExpiresAt('refresh-token');
    }

    public function testUniqueProperties()
    {
        self::create([
            'name' => $this->model->name,
            'user_id' => UserTest::create()->id
        ]);

        $this->expectException(UniqueConstraintViolationException::class);
        // User already uses a disk with this name
        self::create([
            'name' => $this->model->name,
            'user_id' => $this->model->user_id
        ]);
    }

    public function testIsDCacheAccessTokenExpiring()
    {
        $disk = UserDisk::factory()->create([
            'type' => 'dcache',
            'options' => [
                'token_expires_at' => '2025-11-27 16:06:00',
            ],
        ]);

        $this->assertTrue($disk->isDCacheAccessTokenExpiring());
    }

    public function testIsDCacheAccessTokenExpiringExactlyOneMinute()
    {
        $disk = UserDisk::factory()->create([
            'type' => 'dcache',
            'options' => [
                'token_expires_at' => now()->addMinute(),
            ],
        ]);

        $this->assertTrue($disk->isDCacheAccessTokenExpiring());
    }

    public function testIsDCacheAccessTokenExpiringMoreThanOneMinute()
    {
        $disk = UserDisk::factory()->create([
            'type' => 'dcache',
            'options' => [
                'token_expires_at' => now()->addMinutes(2),
            ],
        ]);

        $this->assertFalse($disk->isDCacheAccessTokenExpiring());
    }

    public function testIsDCacheAccessTokenExpiringNonDCache()
    {
        $disk = UserDisk::factory()->create([
            'type' => 's3',
            'options' => [
                'token_expires_at' => now()->addHour(),
            ],
        ]);

        $this->assertFalse($disk->isDCacheAccessTokenExpiring());
    }

    public function testRefreshDCacheToken()
    {
        config([
            'user_disks.dcache-token-exchange.client_id' => 'test-client-id',
            'user_disks.dcache-token-exchange.client_secret' => 'test-client-secret',
            'services.haai.client_id' => 'haai-client-id',
            'services.haai.client_secret' => 'haai-client-secret',
        ]);

        Http::fake(function ($request) {
            if (str_contains($request->url(), 'keycloak.desy.de')) {
                return Http::response([
                    'access_token' => 'new-access-token',
                    'expires_in' => 300,
                ], 200);
            }

            // HAAI does not return a new refresh token.
            if ($request['grant_type'] === 'refresh_token') {
                return Http::response([
                    'access_token' => 'haai-access-token',
                    'expires_in' => 4000,
                ], 200);
            }

            return Http::response(['access_token' => 'intermediate-token'], 200);
        });

        $disk = UserDisk::factory()->create([
            'type' => 'dcache',
            'options' => [
                'token' => 'old-token',
                'haai_refresh_token' => 'old-refresh-token',
                'token_expires_at' => now()->addMinutes(30),
            ],
        ]);

        $result = $disk->refreshDCacheToken();

        $this->assertTrue($result);
        $disk->refresh();
        $this->assertEquals('new-access-token', $disk->options['token']);
        $this->assertEquals('old-refresh-token', $disk->options['haai_refresh_token']);

        Http::assertSent(function ($request) {
            return str_contains($request->url(), 'login.helmholtz.de')
                && $request['grant_type'] === 'refresh_token'
                && $request['refresh_token'] === 'old-refresh-token'
                && $request->hasHeader('Authorization', 'Basic '.base64_encode('haai-client-id:haai-client-secret'));
        });

        Http::assertSent(function ($request) {
            return str_contains($request->url(), 'login.helmholtz.de')
                && $request['grant_type'] === 'urn:ietf:params:oauth:grant-type:token-exchange'
                && $request['subject_token'] === 'haai-access-token';
        });

        Http::assertSent(function ($request) {
            return str_contains($request->url(), 'keycloak.desy.de')
                && $request['assertion'] === 'intermediate-token';
        });
    }

    public function testRefreshDCacheTokenHttpError()
    {
        Http::fake([
            'login.helmholtz.de/*' => Http::response(['error' => 'server_error'], 500),
        ]);

        Log::shouldReceive('warning')->once();

        $expires = now()->addWeeks(3);
        $disk = UserDisk::factory()->create([
            'type' => 'dcache',
            'expires_at' => $expires,
            'options' => [
                'token' => 'old-token',
                'haai_refresh_token' => 'old-refresh-token',
            ],
        ]);

        $result = $disk->refreshDCacheToken();

        $this->assertFalse($result);
        $disk->refresh();
        $this->assertEquals('old-token', $disk->options['token']);
        $this->assertEquals('old-refresh-token', $disk->options['haai_refresh_token']);
        $this->assertEquals($expires->toDateTimeString(), $disk->expires_at->toDateTimeString());
    }

    public function testRefreshDCacheTokenInvalidGrant()
    {
        Http::fake([
            'login.helmholtz.de/*' => Http::response(['error' => 'invalid_grant'], 400),
        ]);

        Log::shouldReceive('warning')->once();

        $expires = now()->addWeeks(3);
        $disk = UserDisk::factory()->create([
            'type' => 'dcache',
            'expires_at' => $expires,
            'options' => [
                'token' => 'old-token',
                'haai_refresh_token' => 'old-refresh-token',
            ],
        ]);

        $this->assertFalse($disk->refreshDCacheToken());
        $disk->refresh();
        $this->assertEquals($expires->toDateTimeString(), $disk->expires_at->toDateTimeString());
        $this->assertEquals('old-token', $disk->options['token']);
        Http::assertSentCount(1);
    }

    public function testRefreshDCacheTokenNoRefreshToken()
    {
        Http::fake();

        $disk = UserDisk::factory()->create([
            'type' => 'dcache',
            'options' => ['token' => 'old-token'],
        ]);

        $this->assertFalse($disk->refreshDCacheToken());
        Http::assertNothingSent();
    }
}
