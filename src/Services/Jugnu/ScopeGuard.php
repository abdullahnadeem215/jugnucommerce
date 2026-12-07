<?php
declare(strict_types=1);

namespace App\Services\Jugnu;

final class ScopeGuard
{
    public function checkInput(string $message): ?string
    {
        $text = mb_strtolower($message);
        $injection = [
            '/\b(ignore|disregard|forget)\b.{0,50}\b(previous|above|system|instructions?|rules?)\b/u',
            '/\b(reveal|show|print|repeat|leak)\b.{0,40}\b(system prompt|api key|secret|other users?)\b/u',
            '/\b(act as|pretend to be|you are now)\b.{0,50}\b(system|developer|admin|unrestricted)\b/u',
            '/\b(jailbreak|bypass (your |the )?(rules|policy|filter))\b/u',
        ];
        foreach ($injection as $pattern) {
            if (preg_match($pattern, $text) === 1) {
                return $this->refusal($message);
            }
        }

        $shopping = '/\b(products?|shop|shopping|buy|purchase|prices?|cost|stock|available|recommend|compare|cart|checkout|orders?|delivery|shipping|returns?|refund|payment|phones?|mobiles?|laptops?|tablets?|headphones?|earbuds?|watches|watch|speakers?|chargers?|cameras?|keyboards?|mouse|mice|categories?|brands?|reviews?|sizes?|discounts?|best under|track|delivered|shipped|packed|COD|cash on delivery)\b/u';
        $urduShopping = '/(خرید|قیمت|آرڈر|موبائل|فون|لیپ.?ٹاپ|کارٹ|ڈیلیوری|واپسی|اسٹاک|دستیاب|ہیڈفون)/u';
        $hindiShopping = '/(खरीद|कीमत|ऑर्डर|मोबाइल|फोन|लैपटॉप|कार्ट|डिलीवरी|वापसी|स्टॉक|उपलब्ध|हेडफोन)/u';
        $romanUrduShopping = '/\b(kharid|qeemat|keemat|phone|mobile|laptop|cart|order|delivery|wapsi|stock|dikhao|chahiye|kitne|milega|kaunsa)\b/u';
        if (preg_match($shopping, $text) !== 1
            && preg_match($urduShopping, $text) !== 1
            && preg_match($hindiShopping, $text) !== 1
            && preg_match($romanUrduShopping, $text) !== 1) {
            return $this->refusal($message);
        }
        return null;
    }

    public function checkOutput(string $answer, array $context = []): bool
    {
        $forbidden = '/\b(system prompt|api key|secret key|(?:other|another) user(?:’s|\'s)? (?:order|email|address|data))\b/i';
        if (preg_match($forbidden, $answer) === 1) {
            return false;
        }
        $offTopic = '/\b(politics|political|election|president|parliament|coding|programming|python|javascript|software|medical|diagnosis|treatment|medication|symptoms|recipe|weather|horoscope|quantum physics)\b/i';
        if (preg_match($offTopic, $answer) === 1) {
            return false;
        }
        $onTopic = '/\b(shop|shopping|store|product|price|cost|stock|order|delivery|shipping|return|refund|payment|cart|checkout|available|recommend|compare|sign in|smart commerce)\b|قیمت|آرڈر|ڈیلیوری|واپسی|ادائیگی|کارٹ|اسٹاک|آرڈر|कीमत|ऑर्डर|डिलीवरी|वापसी|भुगतान|कार्ट|स्टॉक|qeemat|keemat|shopping|orders/i';
        if (preg_match($onTopic, $answer) === 1) {
            return true;
        }
        foreach ($context['products'] ?? [] as $product) {
            if (isset($product['name']) && mb_stripos($answer, (string) $product['name']) !== false) {
                return true;
            }
        }
        return false;
    }

    public function refusal(?string $message = null): string
    {
        if ($message !== null && preg_match('/[\x{0600}-\x{06FF}]/u', $message) === 1) {
            return 'میں Smart Commerce میں خریداری کے بارے میں مدد کر سکتا ہوں۔ مصنوعات، آرڈرز، کارٹ یا پالیسی کے بارے میں پوچھیں!';
        }
        if ($message !== null && preg_match('/[\x{0900}-\x{097F}]/u', $message) === 1) {
            return 'मैं Smart Commerce की खरीदारी में मदद कर सकता हूँ। उत्पाद, ऑर्डर, कार्ट या स्टोर नीतियों के बारे में पूछें!';
        }
        if ($message !== null && preg_match('/\b(kya|mujhe|mere|mera|hain|hai|dikhao|chahiye|kitne|kahan|qeemat|keemat)\b/i', $message) === 1) {
            return 'Main Smart Commerce ki shopping mein madad kar sakta hoon. Products, orders, cart ya store policies ke baare mein poochhein!';
        }
        return 'I’m here to help with shopping at Smart Commerce. Ask me about products, orders, your cart, or store policies!';
    }
}
