<?php

namespace App\Services;

use App\Enums\BarcodeType;
use App\Models\Barcode;
use App\Models\Product;
use RuntimeException;

/**
 * Creates and resolves barcodes. Image rendering is kept abstract so the
 * service works without any external barcode library.
 */
class BarcodeService
{
    /**
     * Create a barcode record for a product, generating a value when omitted.
     */
    public function generate(Product $product, BarcodeType $type, ?string $value = null): Barcode
    {
        $value = $value !== null ? trim($value) : $this->generateValue($product, $type);

        if ($type === BarcodeType::Ean13) {
            $value = $this->normalizeEan13($value);
        }

        if (Barcode::query()->where('value', $value)->exists()) {
            throw new RuntimeException(sprintf('Barcode value "%s" already exists.', $value));
        }

        return Barcode::create([
            'product_id' => $product->id,
            'type' => $type,
            'value' => $value,
            'image_path' => $this->renderImage($value, $type),
        ]);
    }

    /**
     * Resolve a product from a scanned barcode value.
     */
    public function lookup(string $value): ?Product
    {
        $value = trim($value);

        $barcode = Barcode::query()->with('product')->where('value', $value)->first();

        if ($barcode !== null) {
            return $barcode->product;
        }

        return Product::query()->where('barcode_value', $value)->first();
    }

    /**
     * Produce a candidate barcode value for a product/type.
     */
    protected function generateValue(Product $product, BarcodeType $type): string
    {
        return match ($type) {
            BarcodeType::Ean13 => $this->buildEan13(sprintf('%012d', $product->id)),
            BarcodeType::Code128, BarcodeType::Qr => strtoupper($product->sku ?? 'P'.$product->id),
        };
    }

    /**
     * Ensure an EAN-13 value carries a valid 13-digit body + check digit.
     */
    protected function normalizeEan13(string $value): string
    {
        $digits = preg_replace('/\D/', '', $value) ?? '';

        if (strlen($digits) === 12) {
            return $this->buildEan13($digits);
        }

        if (strlen($digits) === 13) {
            $body = substr($digits, 0, 12);
            $expected = $this->ean13CheckDigit($body);

            if ((int) $digits[12] !== $expected) {
                throw new RuntimeException('Invalid EAN-13 check digit.');
            }

            return $digits;
        }

        throw new RuntimeException('EAN-13 value must contain 12 or 13 digits.');
    }

    /**
     * Append the computed check digit to a 12-digit body.
     */
    protected function buildEan13(string $body12): string
    {
        return $body12.$this->ean13CheckDigit($body12);
    }

    /**
     * Compute the EAN-13 check digit for a 12-digit body.
     */
    protected function ean13CheckDigit(string $body12): int
    {
        $sum = 0;
        for ($i = 0; $i < 12; $i++) {
            $digit = (int) $body12[$i];
            $sum += ($i % 2 === 0) ? $digit : $digit * 3;
        }

        return (10 - ($sum % 10)) % 10;
    }

    /**
     * Return the storage path for the barcode image. Real rendering is left to
     * an implementation detail; here we only return a deterministic placeholder.
     */
    protected function renderImage(string $value, BarcodeType $type): string
    {
        return sprintf('barcodes/%s.svg', $value);
    }
}
