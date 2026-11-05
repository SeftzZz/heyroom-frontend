<?php
namespace App\Controllers;
use CodeIgniter\Exceptions\PageNotFoundException;
use CodeIgniter\HTTP\ResponseInterface;
/** Public browser demo fixtures only. Never add production or private data. */
class DemoData extends BaseController
{
    private const FILES = [
        'hotels', 'promos', 'hero-slides', 'hotel-partners', 'partner-content',
        'auth-config', 'members', 'member-bookings', 'loyalty', 'property-applications',
    ];
    public function show(string $name): ResponseInterface
    {
        if (!in_array($name, self::FILES, true)) {
            throw PageNotFoundException::forPageNotFound();
        }
        $data = json_decode(file_get_contents(APPPATH . 'Data/' . $name . '.json'), true, 512, JSON_THROW_ON_ERROR);
        return $this->response->setHeader('Cache-Control', 'no-store')
            ->setHeader('X-Content-Type-Options', 'nosniff')->setJSON($data);
    }
}
