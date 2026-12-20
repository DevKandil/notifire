<?php

namespace DevKandil\NotiFire\Tests\Unit;

use DevKandil\NotiFire\Enums\MessagePriority;
use DevKandil\NotiFire\FcmService;
use DevKandil\NotiFire\Tests\TestCase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Mockery;
use PHPUnit\Framework\Attributes\Test;

class FcmServiceTest extends TestCase
{
    protected FcmService $fcmService;
    protected string $testToken;

    protected function setUp(): void
    {
        parent::setUp();

        // Skip the Google OAuth exchange; the FCM API itself is faked with Http::fake()
        $this->fcmService = new class extends FcmService {
            protected function getGoogleAccessToken(): string
            {
                return 'test-access-token';
            }
        };
        $this->testToken = config('fcm.test_token');
    }

    #[Test]
    public function it_can_build_fcm_service()
    {
        $service = FcmService::build();
        $this->assertInstanceOf(FcmService::class, $service);
    }

    #[Test]
    public function it_can_set_notification_attributes()
    {
        $service = FcmService::build()
            ->withTitle('Test Title')
            ->withBody('Test Body')
            ->withClickAction('test_action')
            ->withImage('test_image.jpg')
            ->withIcon('test_icon.png')
            ->withSound('test_sound.mp3')
            ->withPriority(MessagePriority::HIGH)
            ->withAdditionalData(['key' => 'value']);

        $this->assertInstanceOf(FcmService::class, $service);
    }

    #[Test]
    public function it_fails_to_send_notification_with_empty_token()
    {
        Log::shouldReceive('log')
            ->once()
            ->with('warning', 'Empty FCM token provided', []);

        $result = $this->fcmService->sendNotification('');
        $this->assertFalse($result);
    }

    #[Test]
    public function it_sends_notification_successfully()
    {
        $this->mockSuccessfulApiCall();

        $result = $this->fcmService
            ->withTitle('Test Title')
            ->withBody('Test Body')
            ->sendNotification($this->testToken);

        $this->assertTrue($result);
        Http::assertSent(function (Request $request) {
            return $request->url() === 'https://fcm.googleapis.com/v1/projects/test-project-id/messages:send'
                && $request->hasHeader('Authorization', 'Bearer test-access-token')
                && $request['message']['token'] === $this->testToken
                && $request['message']['notification'] === ['title' => 'Test Title', 'body' => 'Test Body'];
        });
    }

    #[Test]
    public function it_handles_api_error()
    {
        $this->mockFailedApiCall();

        Log::shouldReceive('log')
            ->once()
            ->with('error', 'Failed to send FCM notification', Mockery::any());

        $result = $this->fcmService
            ->withTitle('Test Title')
            ->withBody('Test Body')
            ->sendNotification($this->testToken);

        $this->assertFalse($result);
    }

    #[Test]
    public function it_can_set_raw_message_and_send()
    {
        $this->mockSuccessfulApiCall();

        $rawMessage = [
            'message' => [
                'notification' => [
                    'title' => 'Raw Title',
                    'body' => 'Raw Body',
                ],
                'token' => $this->testToken
            ]
        ];

        $service = $this->fcmService->fromRaw($rawMessage);

        // Verify fromRaw returns the service instance
        $this->assertInstanceOf(FcmService::class, $service);

        // Verify send method works with the raw message
        $response = $service->send();
        $this->assertIsArray($response);
        $this->assertArrayHasKey('name', $response);
        Http::assertSent(fn (Request $request) => $request->data() === $rawMessage);
    }

    #[Test]
    public function it_sends_notification_to_single_topic_successfully()
    {
        $this->mockSuccessfulApiCall();

        $result = $this->fcmService
            ->withTitle('Topic Notification')
            ->withBody('This is a topic notification')
            ->sendToTopics('news');

        $this->assertTrue($result);
        Http::assertSent(fn (Request $request) => $request['message']['topic'] === 'news');
    }

    #[Test]
    public function it_sends_notification_to_multiple_topics_successfully()
    {
        $this->mockSuccessfulApiCall();

        $topics = ['news', 'updates'];
        $result = $this->fcmService
            ->withTitle('Multiple Topics')
            ->withBody('This goes to multiple topics')
            ->sendToTopics($topics);

        $this->assertTrue($result);
        Http::assertSent(
            fn (Request $request) => $request['message']['condition'] === "'news' in topics || 'updates' in topics"
        );
    }

    #[Test]
    public function it_fails_to_send_notification_with_empty_topics()
    {
        Log::shouldReceive('log')
            ->once()
            ->with('warning', 'Empty topics provided', []);

        $result = $this->fcmService->sendToTopics('');
        $this->assertFalse($result);
    }

    #[Test]
    public function it_handles_topic_api_error()
    {
        $this->mockFailedApiCall();

        Log::shouldReceive('log')
            ->once()
            ->with('error', 'Failed to send FCM notification to topics', Mockery::any());

        $result = $this->fcmService
            ->withTitle('Test Title')
            ->withBody('Test Body')
            ->sendToTopics('news');

        $this->assertFalse($result);
    }

    protected function mockSuccessfulApiCall(): void
    {
        Http::fake(['*' => Http::response(['name' => 'test-message-id'])]);
    }

    protected function mockFailedApiCall(): void
    {
        Http::fake(['*' => Http::response(['error' => 'Test error message'])]);
    }
}
