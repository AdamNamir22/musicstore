<?php

namespace App\EventListener;

use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\HttpKernel\Event\ControllerEvent;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\Security\Csrf\CsrfToken;
use Symfony\Component\Security\Csrf\CsrfTokenManagerInterface;

#[AsEventListener]
final class StoreCsrfListener
{
    public function __construct(private readonly CsrfTokenManagerInterface $csrf) {}

    public function __invoke(ControllerEvent $event): void
    {
        $request = $event->getRequest();
        // Symfony Security and the registration form manage their own tokens.
        if ($request->isMethodSafe() || !preg_match('/^(admin_|cart_|checkout_|order_cancel$)/', (string) $request->attributes->get('_route'))) {
            return;
        }

        $value = $request->headers->get('X-CSRF-Token') ?? $request->request->get('_token', '');
        if (!$this->csrf->isTokenValid(new CsrfToken('store', $value))) {
            throw new AccessDeniedHttpException('Please reload the page and try again.');
        }
    }
}
