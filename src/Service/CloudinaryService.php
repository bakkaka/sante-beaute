<?php
namespace App\Service;

use Cloudinary\Cloudinary;

class CloudinaryService
{
    private Cloudinary $cloudinary;

    public function __construct(string $cloudName, string $apiKey, string $apiSecret)
    {
        $this->cloudinary = new Cloudinary([
            'cloud' => [
                'cloud_name' => $cloudName,
                'api_key'    => $apiKey,
                'api_secret' => $apiSecret,
            ],
            'url' => [
                'secure' => true
            ]
        ]);
    }

    // On retourne l'objet ApiResponse directement, pas en array
    public function upload(string $filePath, ?string $folder = null)
    {
        return $this->cloudinary->uploadApi()->upload($filePath, [
            'folder' => $folder ?? 'default',
        ]);
    }

    public function deleteImage(string $publicId)
    {
        return $this->cloudinary->uploadApi()->destroy($publicId);
    }
}
