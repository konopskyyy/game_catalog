<?php

declare(strict_types=1);

namespace App\Shared\Presentation;

use App\Shared\Application\Port\FooterDocumentsProviderInterface;
use App\Shared\Application\Port\SiteSettingsInterface;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Symfony\Component\Security\Csrf\CsrfTokenManagerInterface;

/**
 * Builds the header and footer props common to every React page.
 */
final class LayoutProps
{
    public function __construct(
        private readonly UrlGeneratorInterface $urls,
        private readonly Security $security,
        private readonly CsrfTokenManagerInterface $tokens,
        private readonly FooterDocumentsProviderInterface $footerDocuments,
        private readonly SiteSettingsInterface $siteSettings,
    ) {
    }

    /**
     * @return array<string, mixed>
     */
    public function build(string $title): array
    {
        $user = $this->security->getUser();
        $isAdmin = $this->security->isGranted('ROLE_ADMIN');

        return [
            'title' => $title,
            'homeUrl' => $this->urls->generate('app_home'),
            'catalogUrl' => $this->urls->generate('game_index'),
            'newestUrl' => $this->urls->generate('game_index', ['sort' => 'newest']),
            'loginUrl' => $user ? null : $this->urls->generate('app_login'),
            'registerUrl' => $user ? null : $this->urls->generate('app_register'),
            'panelUrl' => $user ? $this->urls->generate('panel_index') : null,
            'adminUrl' => $isAdmin ? $this->urls->generate('admin_index') : null,
            'logoutUrl' => $user ? $this->urls->generate('app_logout') : null,
            'logoutToken' => $user ? $this->tokens->getToken('logout')->getValue() : null,
            'username' => $user?->getUserIdentifier(),
            'isAdmin' => $isAdmin,
            'blogUrl' => $this->urls->generate('blog_index'),
            'analytics' => $this->siteSettings->analytics(),
            'footer' => [
                'documents' => $this->footerDocuments->documents(),
                'patroniteUrl' => $this->siteSettings->patroniteUrl(),
            ],
            'newsletter' => [
                'subscribeUrl' => $this->urls->generate('newsletter_subscribe'),
                'unsubscribeUrl' => $this->urls->generate('newsletter_unsubscribe_request'),
                'csrfToken' => $this->tokens->getToken('newsletter')->getValue(),
            ],
        ];
    }
}
