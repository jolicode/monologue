<?php

namespace App\EventListener;

use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Event\RequestEvent;
use Symfony\Component\HttpKernel\EventListener\RouterListener;

class SignatureListener
{
    public function __construct(
        #[Autowire('%env(SLACK_SIGNING_SECRET)%')]
        private readonly string $signinSecret,
    ) {
    }

    // The router sets the "slack" request attribute
    #[AsEventListener(after: RouterListener::class)]
    public function verifySignature(RequestEvent $event): void
    {
        if (!$this->signinSecret) {
            return;
        }

        if (!$event->isMainRequest()) {
            return;
        }

        $request = $event->getRequest();

        if (!$request->attributes->get('slack', false)) {
            return;
        }

        $body = (string) $request->getContent();
        $signature = $request->headers->get('X-Slack-Signature');
        $timestamp = $request->headers->get('X-Slack-Request-Timestamp');

        $payload = "v0:{$timestamp}:{$body}";

        $signatureTmp = 'v0=' . hash_hmac('sha256', $payload, $this->signinSecret);

        if ($signatureTmp !== $signature) {
            $event->setResponse(new Response('You are not slack', 401));
        }
    }
}
