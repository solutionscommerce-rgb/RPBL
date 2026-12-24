<?php
/**
 * CMS layout helpers — top nav, sidebar, page chrome.
 *
 * Usage:
 *   $cms = new \RPBL\CMSLayout('Dashboard');
 *   echo $cms->header();
 *   ... page content ...
 *   echo $cms->footer();
 */

namespace RPBL;

class CMSLayout {
    public string $active;
    public string $title;
    public ?array $user;
    public string $section;

    public function __construct(string $title, string $active = '', string $section = '') {
        $this->title = $title;
        $this->active = $active;
        $this->section = $section;
        $this->user = Auth::user();
    }

    private const NAV = [
        ['key' => 'dashboard', 'label' => 'Dashboard', 'href' => '/admin/index.php', 'icon' => 'dashboard'],
        ['key' => 'directory', 'label' => 'Directory', 'href' => '/admin/directory.php', 'icon' => 'directory',
         'children' => [
            ['label' => 'All resources', 'href' => '/admin/directory.php'],
            ['label' => 'Add resource', 'href' => '/admin/directory_edit.php'],
            ['label' => 'Categories', 'href' => '/admin/taxonomy.php?type=categories'],
            ['label' => 'Provider groups', 'href' => '/admin/taxonomy.php?type=provider_groups'],
            ['label' => 'Provider types', 'href' => '/admin/taxonomy.php?type=provider_types'],
            ['label' => 'Countries', 'href' => '/admin/taxonomy.php?type=countries'],
            ['label' => 'Sources', 'href' => '/admin/sources.php'],
            ['label' => 'Duplicate review', 'href' => '/admin/duplicates.php'],
         ]],
        ['key' => 'imports', 'label' => 'Data Imports', 'href' => '/admin/imports.php', 'icon' => 'imports'],
        ['key' => 'trials', 'label' => 'Clinical Trials', 'href' => '/admin/trials.php', 'icon' => 'trials'],
        ['key' => 'research', 'label' => 'Research', 'href' => '/admin/research.php', 'icon' => 'research',
         'children' => [
            ['label' => 'Country coverage', 'href' => '/admin/research.php?tab=coverage'],
            ['label' => 'Maps search log', 'href' => '/admin/research.php?tab=maps'],
            ['label' => 'Candidate review', 'href' => '/admin/research.php?tab=candidates'],
            ['label' => 'Previous research', 'href' => '/admin/research.php?tab=previous'],
         ]],
        ['key' => 'content', 'label' => 'Content', 'href' => '/admin/content.php', 'icon' => 'content',
         'children' => [
            ['label' => 'Articles', 'href' => '/admin/content.php?type=articles'],
            ['label' => 'Videos', 'href' => '/admin/content.php?type=videos'],
            ['label' => 'FAQs', 'href' => '/admin/content.php?type=faqs'],
            ['label' => 'Pages', 'href' => '/admin/content.php?type=pages'],
            ['label' => 'Announcements', 'href' => '/admin/content.php?type=announcements'],
         ]],
        ['key' => 'users', 'label' => 'Users', 'href' => '/admin/users.php', 'icon' => 'users'],
        ['key' => 'analytics', 'label' => 'Analytics', 'href' => '/admin/analytics.php', 'icon' => 'analytics'],
        ['key' => 'support', 'label' => 'Support', 'href' => '/admin/support.php', 'icon' => 'support'],
        ['key' => 'settings', 'label' => 'Settings', 'href' => '/admin/settings.php', 'icon' => 'settings'],
        ['key' => 'audit', 'label' => 'Audit Log', 'href' => '/admin/audit.php', 'icon' => 'audit'],
        ['key' => 'system', 'label' => 'System Status', 'href' => '/admin/system.php', 'icon' => 'system'],
    ];

    private function iconSvg(string $name): string {
        $icons = [
            'dashboard' => '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="7" height="9"/><rect x="14" y="3" width="7" height="5"/><rect x="14" y="12" width="7" height="9"/><rect x="3" y="16" width="7" height="5"/></svg>',
            'directory' => '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M20 7h-4V5a2 2 0 0 0-2-2h-4a2 2 0 0 0-2 2v2H4a2 2 0 0 0-2 2v9a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2V9a2 2 0 0 0-2-2z"/></svg>',
            'imports' => '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="17 8 12 3 7 8"/><line x1="12" y1="3" x2="12" y2="15"/></svg>',
            'trials' => '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M10 2v6l-5 8a4 4 0 0 0 4 6h6a4 4 0 0 0 4-6l-5-8V2"/><line x1="8" y1="2" x2="16" y2="2"/></svg>',
            'research' => '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/></svg>',
            'content' => '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="16" y1="13" x2="8" y2="13"/><line x1="16" y1="17" x2="8" y2="17"/><polyline points="10 9 9 9 8 9"/></svg>',
            'users' => '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>',
            'analytics' => '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="18" y1="20" x2="18" y2="10"/><line x1="12" y1="20" x2="12" y2="4"/><line x1="6" y1="20" x2="6" y2="14"/></svg>',
            'support' => '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 11.5a8.38 8.38 0 0 1-.9 3.8 8.5 8.5 0 0 1-7.6 4.7 8.38 8.38 0 0 1-3.8-.9L3 21l1.9-5.7a8.38 8.38 0 0 1-.9-3.8 8.5 8.5 0 0 1 4.7-7.6 8.38 8.38 0 0 1 3.8-.9h.5a8.48 8.48 0 0 1 8 8v.5z"/></svg>',
            'settings' => '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 1 1-2.83 2.83l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 0 1-4 0v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 1 1-2.83-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 0 1 0-4h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 1 1 2.83-2.83l.06.06a1.65 1.65 0 0 0 1.82.33H9a1.65 1.65 0 0 0 1-1.51V3a2 2 0 0 1 4 0v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 1 1 2.83 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82V9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 0 1 0 4h-.09a1.65 1.65 0 0 0-1.51 1z"/></svg>',
            'audit' => '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/></svg>',
            'system' => '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M22 12h-4l-3 9L9 3l-3 9H2"/></svg>',
        ];
        return $icons[$name] ?? '';
    }

    public function header(): string {
        $u = $this->user;
        $userName = $u ? e($u['name']) : 'Unknown';
        $userEmail = $u ? e($u['email']) : '';
        $role = $u ? ucfirst($u['role']) : '';
        $navHtml = '';
        foreach (self::NAV as $item) {
            $hasChild = !empty($item['children']);
            $class = $this->active === $item['key'] ? ' class="active"' : '';
            $navHtml .= '<li' . $class . '>';
            $navHtml .= '<a href="' . e($item['href']) . '">' . $this->iconSvg($item['icon']) . '<span>' . e($item['label']) . '</span></a>';
            if ($hasChild && ($this->active === $item['key'] || $this->section === $item['key'])) {
                $navHtml .= '<ul class="subnav">';
                foreach ($item['children'] as $child) {
                    $navHtml .= '<li><a href="' . e($child['href']) . '">' . e($child['label']) . '</a></li>';
                }
                $navHtml .= '</ul>';
            }
            $navHtml .= '</li>';
        }
        $csrf = Auth::csrfToken();
        return <<<HTML
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>{$this->title} — RP Beyond Limits CMS</title>
<meta name="theme-color" content="#1a237e">
<meta name="robots" content="noindex, nofollow">
<link rel="stylesheet" href="/admin/assets/css/admin.css">
<script>window.CSRF_TOKEN = "{$csrf}";</script>
</head>
<body>
<a class="skip-link" href="#main">Skip to main content</a>
<header class="cms-header">
  <div class="cms-header-inner">
    <a class="cms-brand" href="/admin/index.php">
      <img src="/assets/img/logo.svg" alt="" width="28" height="28">
      <span>RP Beyond Limits <small>CMS</small></span>
    </a>
    <button class="cms-menu-toggle" type="button" aria-label="Toggle menu" aria-expanded="false" aria-controls="cms-side-nav">
      <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="3" y1="6" x2="21" y2="6"/><line x1="3" y1="12" x2="21" y2="12"/><line x1="3" y1="18" x2="21" y2="18"/></svg>
    </button>
    <div class="cms-user">
      <span class="cms-user-info">
        <span class="cms-user-name">{$userName}</span>
        <span class="cms-user-role">{$role}</span>
      </span>
      <a class="btn btn-sm btn-ghost" href="/admin/logout.php">Sign out</a>
      <a class="btn btn-sm btn-secondary" href="/" target="_blank" rel="noopener">View site →</a>
    </div>
  </div>
</header>
<div class="cms-layout">
  <aside class="cms-side" id="cms-side-nav" aria-label="CMS navigation">
    <nav><ul>{$navHtml}</ul></nav>
  </aside>
  <main id="main" class="cms-main">
HTML;
    }

    public function footer(): string {
        return <<<HTML
  </main>
</div>
<script src="/admin/assets/js/admin.js" defer></script>
</body>
</html>
HTML;
    }
}
