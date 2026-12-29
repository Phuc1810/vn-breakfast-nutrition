<?php
declare(strict_types=1);

namespace App\Controllers\Api;

use App\Core\Controller;
use App\Core\Session;
use App\Models\DatasetMeta;
use App\Models\Dish;
use App\Services\NutritionRules;

/**
 * API Kho Món Sáng công khai (GET /api/dishes) hỗ trợ ETag & 304 Not Modified.
 */
final class DishApiController extends Controller
{
    public function index(): void
    {
        Session::closeEarly();

        $meta = (new DatasetMeta())->getCurrent();
        $datasetVersion = $meta['dataset_version'];
        $rulesVersion = NutritionRules::RULES_VERSION;
        $etag = sprintf('"bsv-d%d-r%s"', $datasetVersion, $rulesVersion);

        $ifNoneMatch = (string)($_SERVER['HTTP_IF_NONE_MATCH'] ?? '');

        if (!headers_sent()) {
            header('ETag: ' . $etag);
            header('Cache-Control: no-cache');
        }

        if ($ifNoneMatch !== '' && self::etagMatches($ifNoneMatch, $etag)) {
            if (!headers_sent()) {
                http_response_code(304);
            }
            return;
        }

        $catalog = (new Dish())->getPublishedCatalog();

        $this->json(true, [
            'dataset_version' => $datasetVersion,
            'updated_at'      => $meta['updated_at'],
            'rules_version'   => $rulesVersion,
            'rules'           => NutritionRules::toClientConfig(),
            'dishes'          => $catalog['dishes'],
            'smart_swaps'     => $catalog['smart_swaps'],
        ], 'Tải danh mục món sáng thành công.');
    }

    /**
     * So khớp If-None-Match theo chuẩn RFC 9110 (hỗ trợ *, danh sách phẩy và tiền tố W/).
     */
    public static function etagMatches(string $ifNoneMatch, string $currentEtag): bool
    {
        $trimmed = trim($ifNoneMatch);
        if ($trimmed === '*') {
            return true;
        }

        $normalizedCurrent = self::stripWeakPrefix($currentEtag);
        foreach (explode(',', $trimmed) as $candidate) {
            $token = self::stripWeakPrefix(trim($candidate));
            if ($token !== '' && hash_equals($normalizedCurrent, $token)) {
                return true;
            }
        }

        return false;
    }

    private static function stripWeakPrefix(string $etag): string
    {
        if (str_starts_with($etag, 'W/') || str_starts_with($etag, 'w/')) {
            return trim(substr($etag, 2));
        }
        return $etag;
    }
}
