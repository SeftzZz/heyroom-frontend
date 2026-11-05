<?php
namespace App\Controllers;
use CodeIgniter\HTTP\RedirectResponse;
use CodeIgniter\Exceptions\PageNotFoundException;

/** Legacy bookmarks redirect to canonical paths, retaining the raw query. */
class LegacyUrls extends BaseController
{
    protected $helpers = ['url'];
    public function home(): RedirectResponse { return $this->canonical(''); }
    public function page(string $page): RedirectResponse
    {
        if (!in_array($page, ['booking','login','register','member','partners'], true)) {
            throw PageNotFoundException::forPageNotFound();
        }
        return $this->canonical($page);
    }
    private function canonical(string $path): RedirectResponse
    {
        $query = $this->request->getUri()->getQuery();
        return redirect()->to(base_url($path) . ($query !== '' ? '?' . $query : ''), 301);
    }
}
