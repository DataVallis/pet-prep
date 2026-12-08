<?php

namespace App\Services;

use App\Enums\AiCallFailure;
use App\Enums\AiSpendPurpose;
use App\Enums\BreedType;
use App\Enums\LifeStage;
use App\Enums\PetPhaseClip;
use App\Enums\PetStateEnum;
use App\Enums\PetTransition;
use App\Enums\Species;
use App\Models\Pet;
use App\Models\PetMedia;
use App\Services\Media\AiCallException;
use App\Services\Media\FalGateway;
use App\Services\Media\MediaProfiles;
use App\Services\Media\ModelProfile;
use App\Services\Media\PetAppearancePrompt;
use Illuminate\Support\Facades\Log;

/**
 * FalAiService — pet media on fal.ai.
 *
 * - Reference image (Pet DNA anchor): synchronous call (profile
 *   media.reference_image_profile), only ever executed from a queued job
 *   (never inside an HTTP request / DB transaction).
 * - State videos (image-to-video, profile media.state_video_profile): submitted
 *   to the queue API with our signed webhook; matched via pet_media.request_id
 *   (M4-03). The pipeline itself lives in Media\PetMediaService.
 *
 * All HTTP goes through Media\FalGateway (spend caps + ledger, M4-07).
 * Pet DNA v2 (unique traits) lives in Media\PetDnaService; generateInitialPetDna()
 * below is the pre-M4 v1 builder (AI_PET_DNA_VERSION=1).
 */
class FalAiService
{
    public function __construct(
        private readonly FalGateway $gateway,
        private readonly MediaProfiles $profiles,
        private readonly PetAppearancePrompt $prompts,
    ) {}

    /**
     * Check if fal.ai integration is enabled (API key configured).
     */
    public function isEnabled(): bool
    {
        return filled(config('services.fal_ai.key'));
    }

    // ──────────────────────────────────────────────────────────────
    //  Pet DNA
    // ──────────────────────────────────────────────────────────────

    /**
     * Build the Pet DNA payload for a new pet. Pure and offline: no network call.
     * The reference image is generated later by GeneratePetReferenceImageJob.
     *
     * @return array{seed: int, visual_traits: array<string, string>, prompt_anchor: string, reference_image_url: null}
     */
    public function generateInitialPetDna(BreedType $breed): array
    {
        // Legacy DNA v1 has dog prompts only (M5-R06-01 / M5-R06-07): a cat never
        // gets one — PairingService builds DNA v2 for every cat.
        if ($breed->species() !== Species::Dog) {
            throw new \InvalidArgumentException("Legacy pet DNA v1 has no prompts for {$breed->value}.");
        }

        $seed = random_int(1, 4294967295);

        return [
            'seed' => $seed,
            'visual_traits' => $this->buildVisualTraits($breed, $seed),
            'prompt_anchor' => $this->buildPromptAnchor($breed),
            'reference_image_url' => null,
        ];
    }

    private function buildPromptAnchor(BreedType $breed): string
    {
        return match ($breed) {
            BreedType::Mutt => 'A friendly medium-sized mutt dog with a mix of golden brown and white fur, '
                .'short smooth coat, amber eyes, floppy ears, white blaze on chest, '
                .'photorealistic, studio quality, natural lighting',

            BreedType::BorderCollie => 'A beautiful Border Collie dog with classic black and white markings, '
                .'medium-length double coat, bright intelligent brown eyes, erect expressive ears, '
                .'white blaze on face, photorealistic, studio quality, natural lighting',

            // M5-R10: FCI 122 (S48) — solid colour, short dense coat, otter tail,
            // hanging ears, brown or hazel eyes (docs/research/dog-data labrador_retriever.appearance).
            BreedType::LabradorRetriever => 'A friendly Labrador Retriever dog with a solid yellow coat, '
                .'short dense coat, kind brown eyes, ears hanging close to the head, thick tapering otter tail, '
                .'strongly built with a broad head and deep chest, photorealistic, studio quality, natural lighting',

            // M5-R10-02: FCI 111 (S63) — gold or cream (neither red nor mahogany),
            // flat or wavy feathered coat, dense water-resisting undercoat, dark brown
            // eyes, level tail (docs/research/dog-data golden_retriever.appearance).
            BreedType::GoldenRetriever => 'A friendly Golden Retriever dog with a golden coat, '
                .'flat or wavy medium-length coat with good feathering and a dense water-resisting undercoat, '
                .'kind dark brown eyes, moderate-sized hanging ears, feathered tail carried level with the back, '
                .'symmetrical and powerful build, photorealistic, studio quality, natural lighting',

            // M5-R10-03: FCI 101 (S76) / RKC standard (S79) — small, compact, smooth
            // coat; fawn, brindle or pied only (never merle, S78); bat ears; moderate
            // face with visibly open nostrils, "no point exaggerated" (David 2026-10-10).
            BreedType::FrenchBulldog => 'A friendly French Bulldog dog with a fawn coat, '
                .'short smooth glossy coat, upright bat ears, dark round eyes, '
                .'moderate muzzle with visibly open nostrils, short low-set tail, '
                .'small, sturdy and compact build, photorealistic, studio quality, natural lighting',

            // M5-R10-04: FCI 166 (S95) / RKC standard (S98) — black with tan / gold
            // markings (never white, S95), erect ears, double coat; level back and
            // moderate hind legs, "free from exaggeration" (welfare rule, RKC Breed Watch S99).
            BreedType::GermanShepherd => 'A friendly German Shepherd dog with a black and tan coat, '
                .'dense double coat, erect pointed ears, dark almond-shaped eyes, '
                .'bushy tail hanging in a gentle curve, level back with moderate natural hind legs, '
                .'powerful, well-muscled, balanced build, photorealistic, studio quality, natural lighting',

            // M5-R10-05: FCI 136 (S103) / RKC standard (S106) — Blenheim, tricolour, ruby
            // or black and tan only (never chocolate, S105); long feathered ears, silky
            // coat; visible tapered muzzle, eyes "not prominent" (welfare rule, Breed Watch S107).
            BreedType::CavalierKingCharlesSpaniel => 'A friendly Cavalier King Charles Spaniel dog with a Blenheim coat, '
                .'long silky coat with plenty of feathering, long high-set feathered ears, '
                .'large dark round eyes that are not protruding, visible well-tapered muzzle with open nostrils, '
                .'small, graceful, well-balanced build, photorealistic, studio quality, natural lighting',

            // M5-R10-06: FCI 161 (S111) / RKC standard (S114) — standard colours only,
            // tricolour first; short dense coat, long low-set ears with rounded tips,
            // broad nose with wide nostrils, muzzle not snipy, white tail tip.
            BreedType::Beagle => 'A friendly Beagle dog with a tricolour coat, '
                .'short dense weatherproof coat, long low-set ears with rounded tips hanging close to the cheeks, '
                .'dark brown eyes with a mild appealing expression, broad nose with wide nostrils, moderate muzzle, '
                .'tail carried gaily with a white tip, sturdy, compact build, photorealistic, studio quality, natural lighting',

            // M5-R10-07: FCI 172 (S118) / RKC standard (S121) — solid standard colours only,
            // black first; dense curly coat in a short even trim (no show clip), long wide
            // low-set ears, long fine head with straight muzzle, natural undocked tail.
            BreedType::StandardPoodle => 'An elegant Standard Poodle dog with a solid black coat, '
                .'dense curly coat in a short, even all-over trim, long wide ears set low and hanging close to the face, '
                .'dark almond-shaped eyes, long fine head with a straight muzzle and black nose, '
                .'natural tail set rather high, well-balanced build with proud carriage, photorealistic, studio quality, natural lighting',

            // M5-R10-08: RKC standard (S126) — standard colours only, red first, never dapple;
            // smooth coat; welfare rule (long back, IVDD): moderate body length, ground clearance.
            BreedType::Dachshund => 'A Dachshund dog with a red, dense, short smooth coat, '
                .'broad rounded ears set high, dark almond-shaped eyes, long head tapering to a black nose, '
                .'moderately long muscular body with a level back and enough ground clearance, '
                .'tail continuing the line of the back, photorealistic, studio quality, natural lighting',

            // M5-R10-09: FCI 342 (S131) — standard colours only (merle is standard here),
            // blue merle first; medium-length coat with a moderate mane, triangular high-set
            // ears breaking forward, almond eyes, natural long tail (no docking).
            BreedType::AustralianShepherd => 'An alert Australian Shepherd dog with a blue merle coat with white and copper markings, '
                .'medium-length straight to wavy coat with a moderate mane, triangular high-set ears breaking forward, '
                .'almond-shaped eyes fully surrounded by colour, moderate muzzle, natural long tail, '
                .'well-balanced athletic build, photorealistic, studio quality, natural lighting',

            // M5-R10-10: FCI 250 (S136) — FCI colours only (never merle, RKC S139), fawn first;
            // very long soft wavy natural coat, drop ears along the cheeks, large dark almond
            // eyes, tail rolled over the back.
            BreedType::Havanese => 'A cheerful Havanese dog with a fawn coat, '
                .'very long, soft, wavy natural coat, drop ears falling along the cheeks, '
                .'large dark brown almond-shaped eyes, muzzle as long as the skull, tail carried high and curled over the back, '
                .'sturdy little body low on the legs, photorealistic, studio quality, natural lighting',

            // M5-R10-11: FCI 85 (S142) — white is the only standard colour; harsh double coat
            // about 5 cm, small erect pointed ears, dark eyes under heavy eyebrows, black nose,
            // straight tail carried jauntily (never docked); healthy skin (RKC Breed Watch S146).
            BreedType::WestHighlandWhiteTerrier => 'A confident West Highland White Terrier dog with a pure white coat, '
                .'harsh straight double coat about 5 cm long with healthy skin, small erect pointed ears, '
                .'dark eyes set wide apart under heavy eyebrows, black nose, straight tail carried jauntily, '
                .'small strongly built body with a deep chest, photorealistic, studio quality, natural lighting',

            // M5-R10-12: FCI 45 (S150) — tricolour is the only standard colour (jet black, rich
            // tan, symmetrical white blaze / chest); long shining straight or slightly wavy coat,
            // medium triangular hanging ears, dark brown almond eyes, bushy tail hanging down.
            BreedType::BerneseMountainDog => 'A calm Bernese Mountain Dog with a tricolour coat: jet black with rich tan '
                .'on the cheeks, above the eyes and on the legs, a symmetrical white blaze and white chest, '
                .'long shining straight coat, medium triangular ears hanging flat, dark brown almond-shaped eyes, '
                .'bushy tail hanging down, strong sturdy balanced body, photorealistic, studio quality, natural lighting',

            // M5-R10-13: FCI 270 (S158) — black, grey, agouti, sable, red and white (never merle
            // or brindle), grey and white first; double medium-length coat, thick erect
            // triangular ears, blue or brown almond eyes, fox-brush tail; moderate, never heavy.
            BreedType::SiberianHusky => 'A friendly Siberian Husky dog with a grey and white coat and a white face mask, '
                .'double medium-length well-furred coat, thick triangular strongly erect ears, '
                .'blue almond-shaped eyes set obliquely, well-furred fox-brush tail, '
                .'moderately compact athletic build, light on its feet, photorealistic, studio quality, natural lighting',

            // M5-R10-19: FCI 147 (S166) — black with clearly defined rich tan markings only (white
            // markings a fault); coarse dense flat coat, pendant triangular ears, dark brown almond
            // eyes, natural tail; Breed Watch S173 → moderate muzzle, level back, sound hind legs.
            BreedType::Rottweiler => 'A calm Rottweiler dog, black with clearly defined rich tan markings on the cheeks, '
                .'muzzle, chest and legs and above the eyes, short coarse dense flat coat, medium triangular pendant ears, '
                .'dark brown almond-shaped eyes, natural undocked tail, moderate muzzle, powerful compact build with a level back '
                .'and sound hind legs, photorealistic, studio quality, natural lighting',

            // M5-R10-20: RKC standard (S178) / FCI 149 (S175) — red, fawn, white, brindle, pied
            // (never black, black and tan, merle — S175, S179); rose ears, smooth coat; welfare
            // rule (Breed Watch S182): moderate face with wide-open nostrils, light wrinkle, straight tail.
            BreedType::Bulldog => 'A calm Bulldog dog with a red and white coat, '
                .'fine short smooth coat, small rose ears, very dark round eyes, '
                .'moderate short broad muzzle with large wide-open nostrils and only a light wrinkle, '
                .'natural straight low-set tail, thick-set but sound and compact build, photorealistic, studio quality, natural lighting',

            // M5-R10-21: AKC standard via GSPCA (S186) / FCI 119 (S184) — liver, liver and white,
            // black, black and white (never tan / red / lemon / solid white — S186); short hard
            // coat, broad flat ears, dark almond eyes; natural undocked tail (Claude's proposal, open for David).
            BreedType::GermanShorthairedPointer => 'An alert German Shorthaired Pointer dog with a liver roan coat and a solid liver head, '
                .'short dense hard coat, broad flat ears set high and hanging close to the head, dark brown almond-shaped eyes, '
                .'natural undocked tail, noble athletic balanced build, photorealistic, studio quality, natural lighting',

            // M5-R10-22: FCI 86 (S190) / RKC (S193) — dark steel blue and tan is the only standard
            // colour; long straight glossy silky coat that never impedes movement, small erect
            // V-shaped tan ears, dark eyes, black nose; natural undocked tail (an FCI option).
            BreedType::YorkshireTerrier => 'An alert Yorkshire Terrier dog with a dark steel blue and rich tan coat, '
                .'long straight glossy silky coat of natural pet length, small erect V-shaped tan ears, '
                .'dark sparkling eyes, black nose, natural undocked tail, tiny compact toy body, '
                .'photorealistic, studio quality, natural lighting',

            // M5-R10-23: FCI 343 (S197) — natural uncropped ears and natural tail (FCI 2023;
            // cropping / docking illegal in the UK, PDSA S199); short shiny dense coat; strong
            // square moderate muzzle; solid black as the anchor (first FCI colour).
            BreedType::CaneCorso => 'A calm, alert Cane Corso dog with a solid black short shiny dense coat, '
                .'natural uncropped triangular ears held close to the cheeks, dark eyes, strong square moderate muzzle, '
                .'tight lips and eyelids, natural undocked tail, robust athletic build slightly longer than tall, '
                .'photorealistic, studio quality, natural lighting',

            // M5-R10-24: FCI 39 (S202) — red with white markings as the anchor (first standard
            // colour); natural undocked tail (standard option, S205); moderate body length.
            BreedType::PembrokeWelshCorgi => 'An alert, friendly Pembroke Welsh Corgi dog with a red coat and white markings on the legs, chest and neck, '
                .'medium-length straight coat with a dense undercoat, pricked medium rounded ears, foxy head, round brown eyes, black nose, '
                .'low-set sturdy body of moderate length with a level back, natural undocked tail, '
                .'photorealistic, studio quality, natural lighting',

            // M5-R10-25: FCI 143 (S207) — black with rust red tan markings as the anchor (first
            // standard colour); ears and tail left natural (FCI 2015), never cropped or docked.
            BreedType::Dobermann => 'A calm, alert Dobermann dog with a black coat and clearly defined rust red tan markings, '
                .'short hard smooth shiny coat, natural uncropped ears dropped close to the cheeks, long wedge-shaped head, '
                .'medium oval dark eyes, black nose, strong muscular elegant square build, natural undocked tail, '
                .'photorealistic, studio quality, natural lighting',

            // M5-R10-26: RKC standard (S217) / FCI 144 (S213) — fawn with a black mask as the anchor
            // (first standard colour); natural ears and tail, never cropped or docked; welfare rule
            // (Breed Watch S216, VetCompass S220): moderate muzzle with wide open nostrils.
            BreedType::Boxer => 'A friendly, alert Boxer dog with a golden fawn coat and a black mask, '
                .'short glossy smooth coat, natural uncropped ears lying close to the cheeks, '
                .'broad, deep, moderate muzzle with wide open nostrils, dark brown eyes, '
                .'square, athletic, muscular build, natural undocked tail, '
                .'photorealistic, studio quality, natural lighting',

            // M5-R10-27: FCI 183 (S221) / AKC (S225) — pepper and salt as the anchor (all three
            // standards); natural drop ears and tail, never cropped or docked; never white.
            BreedType::MiniatureSchnauzer => 'A friendly, alert Miniature Schnauzer dog with a pepper and salt coat and a dark facial mask, '
                .'harsh wiry dense coat with bushy eyebrows and a beard, natural uncropped V-shaped ears folding forward, '
                .'dark oval eyes, black nose, small, sturdy, nearly square build, natural undocked tail, '
                .'photorealistic, studio quality, natural lighting',

            // M5-R10-28: FCI 208 (S229) / RKC standard (S232) — gold and white parti-colour as the
            // anchor; welfare breed (BVA S236): moderate muzzle with open nostrils; never merle.
            BreedType::ShihTzu => 'A friendly, alert Shih Tzu dog with a long gold and white coat, '
                .'long dense straight coat, large dark round eyes that are not prominent, large drooping ears with long hair, '
                .'short square muzzle drawn moderate with clearly open nostrils, black nose, small sturdy body, '
                .'heavily plumed tail carried over the back, '
                .'photorealistic, studio quality, natural lighting',

            // M5-R10-29: FCI 235 (S239) / RKC standard (S242) — fawn with a black mask as the anchor;
            // welfare (RKC Breed Watch S244): tight eyelids and a sound build; natural ears; never merle.
            BreedType::GreatDane => 'A friendly, noble Great Dane dog with a fawn coat and a black mask, '
                .'very short smooth glossy coat, dark medium-sized eyes with tight eyelids, natural uncropped ears folded forward, '
                .'long narrow head with a broad muzzle, black nose, very large, powerful and elegant body, '
                .'natural tail reaching to the hocks, '
                .'photorealistic, studio quality, natural lighting',

            // M5-R10-30: RKC standard (S249) / FCI 97 (S246) — bright orange as the anchor (a whole
            // colour both standards name by name); natural untrimmed double coat; never merle, never white
            // markings on a coloured dog.
            BreedType::Pomeranian => 'A lively, friendly Pomeranian dog with a bright orange coat, '
                .'profuse natural double coat with a full frill round the neck and chest, small erect ears set high, '
                .'fox-like head with a fine muzzle, dark medium-sized eyes, black nose, '
                .'plumed tail turned over the back, tiny compact toy body, '
                .'photorealistic, studio quality, natural lighting',

            // M5-R10-31: FCI 140 (S254) / RKC standard (S257) — brindle with white markings as the anchor
            // (the colour both standards prefer); natural erect ears (never cropped) and a short natural
            // tail (never docked); welfare breed (brachycephalic — PDSA S259, RKC S261, BVA S92): moderate
            // muzzle with clearly open nostrils, no wrinkles; never solid, blue, liver, fawn or merle.
            BreedType::BostonTerrier => 'A friendly, lively Boston Terrier dog with a brindle coat and white markings, '
                .'white muzzle band, white blaze between the eyes and white forechest, short smooth bright coat, '
                .'small natural erect ears, large round dark eyes set wide apart that are not bulging, '
                .'moderate short square muzzle free from wrinkles with a black wide nose and clearly open nostrils, '
                .'compact well-balanced body, short natural straight tail carried low, '
                .'photorealistic, studio quality, natural lighting',

            // M5-R10-32: FCI 367 (S265) / AKC standard (S266) — colours "with no order of preference",
            // blue merle as the anchor (merle is standard for this breed, as the Australian Shepherd);
            // triangular high-set folding ears, natural undocked tail (the game never draws docking).
            BreedType::MiniatureAmericanShepherd => 'An alert, athletic Miniature American Shepherd dog with a blue merle coat with white and copper markings, '
                .'medium-length straight to wavy weather-resistant coat, triangular high-set ears folding forward, '
                .'almond-shaped eyes fully surrounded by colour, moderate muzzle, natural undocked tail, '
                .'small, agile body slightly longer than tall, photorealistic, studio quality, natural lighting',

            // M5-R10-33: KC standard (S274) / FCI 218 (S273) — every colour except merle; fawn as the anchor;
            // smooth coat (the RKC Smooth Coat breed, S275); welfare: a moderate apple-dome head and muzzle,
            // eyes not protruding (S274 "not protruding"); natural sickle tail.
            BreedType::Chihuahua => 'A small, alert, smooth-coated Chihuahua dog with a fawn coat, '
                .'short soft close and glossy coat, moderately rounded apple-dome head with a moderately short, slightly pointed muzzle, '
                .'large round dark eyes that are not protruding, large flaring erect ears, '
                .'medium-length sickle tail carried up over the back, tiny dainty compact body, '
                .'photorealistic, studio quality, natural lighting',
            // M5-R10-34: KC standard (S282) — liver and white as the anchor (also black and white, either
            // with tan markings; never roan / lemon / red / orange); natural tail (KC "Previously customarily docked.").
            BreedType::EnglishSpringerSpaniel => 'A medium-sized, compact and athletic English Springer Spaniel dog with a liver and white coat, '
                .'close straight medium-length coat with moderate feathering on the ears, legs and chest, '
                .'long lobular well-feathered ears hanging close to the head, medium almond-shaped dark hazel eyes with a kind expression, '
                .'natural undocked feathered tail carried low, '
                .'photorealistic, studio quality, natural lighting',
            // M5-R10-35: FCI standard (S290) — sable and white as the anchor (also tricolour, blue merle,
            // black and white, black and tan; never brindle, white body patches or a double merle).
            BreedType::ShetlandSheepdog => 'A small, lithe and graceful Shetland Sheepdog dog with a sable and white coat, '
                .'long harsh straight double coat with an abundant mane and frill, '
                .'small ears carried semi-erect with the tips folding forward, dark brown almond-shaped eyes with a gentle expression, '
                .'head shaped like a long blunt wedge, natural low-set tail with abundant hair, '
                .'photorealistic, studio quality, natural lighting',
            // M5-R10-36: RKC standard (S299) / FCI 95 (S297) — orange and white as the anchor (also liver and white,
            // roans, black and white, tricolour; never a solid colour); naturally short (bob) tail (S298 / S297).
            BreedType::Brittany => 'A medium-sized, compact, short-backed and athletic Brittany dog with an orange and white coat, '
                .'dense, fairly fine, flat or slightly wavy medium-length coat, '
                .'high-set triangular ears slightly rounded at the tip lying flat against the cheeks, expressive brown eyes, '
                .'slightly rounded skull with a tapered muzzle, naturally short bob tail, leggy and agile pointing-dog build, '
                .'photorealistic, studio quality, natural lighting',
            // M5-R10-37: AKC standard (S307) / FCI 167 (S304) — buff as the anchor (also black, black and tan, red,
            // chocolate, parti-colours with white; never merle, never blue eyes); natural undocked tail in the game.
            BreedType::AmericanCockerSpaniel => 'A small, compact and sturdy American Cocker Spaniel dog with a buff coat, '
                .'silky, flat or slightly wavy coat with moderate feathering on the ears, chest, belly and legs, '
                .'long lobular well-feathered ears set low, round full dark brown eyes, '
                .'rounded skull with a pronounced stop and a broad deep muzzle, natural undocked tail carried level with the back, '
                .'photorealistic, studio quality, natural lighting',

            // M5-R10-38: FCI 15 Malinois variety (S313) / AKC standard (S315) — fawn with black overlay and a black
            // mask as the anchor (also mahogany, AKC); never black, brindle, merle or white patches; natural ears and tail.
            BreedType::BelgianMalinois => 'A medium-large, square, elegant and powerful Belgian Malinois dog (Belgian Shepherd, short-haired variety) '
                .'with a short fawn coat with black overlay and a pronounced black mask, short straight hard coat fuller at the neck and tail, '
                .'rather small high-set triangular erect ears, medium almond-shaped dark brown eyes, '
                .'proud head carriage, natural full tail reaching the hock carried low, '
                .'photorealistic, studio quality, natural lighting',

            // M5-R10-39: FCI 163 (S320) — black, white and tan tricolour as the anchor (also lemon and white);
            // welfare (RKC Breed Watch Category 3, S322): moderate ears, tight eyelids, little loose skin,
            // adequate ground clearance. Never merle.
            BreedType::BassetHound => 'A short-legged, sturdy, well-balanced Basset Hound dog '
                .'with a smooth short black, white and tan tricolour coat, long low-set velvety ears of moderate length, '
                .'dark lozenge-shaped eyes with tight eyelids, supple skin with only a little wrinkle at the brow, '
                .'adequate ground clearance, rather long tapering tail, '
                .'photorealistic, studio quality, natural lighting',

            // M5-R10-40: FCI 57 (S327) — russet gold as the anchor (also dark sandy gold); self-coloured
            // nose (AKC S331), natural tail (FCI where docking is prohibited). Never brown, pale yellow or
            // parti-coloured.
            BreedType::HungarianVizsla => 'A medium-sized, elegant, lean and muscular Hungarian Vizsla dog '
                .'with a short, dense, smooth russet gold coat, a self-coloured reddish-brown nose, '
                .'slightly oval brown eyes, medium-set ears hanging close to the cheeks, '
                .'natural undocked tail reaching the hock, '
                .'photorealistic, studio quality, natural lighting',

            // M5-R10-41: FCI 5 (S336) / AKC standard (S343) — golden as the anchor (also black, liver, roans,
            // parti-colours, tricolour); natural undocked tail (the AKC standard says docked). Never merle.
            BreedType::EnglishCockerSpaniel => 'A merry, sturdy, compact English Cocker Spaniel dog with a golden coat, '
                .'flat silky coat of medium length with moderate feathering on the ears, chest and legs, '
                .'long lobular ears set low with silky feathering, brown eyes, '
                .'square muzzle with a distinct stop, natural undocked tail carried level, '
                .'photorealistic, studio quality, natural lighting',

            // M5-R10-42: FCI 65 (S346) / AKC standard (S349) — pure white is the only standard colour;
            // long, straight, silky single coat, very dark round eyes with black rims, black nose,
            // plumed tail over the back.
            BreedType::Maltese => 'A gentle, lively little Maltese dog with a pure white coat, '
                .'long, straight, silky single coat falling like a mantle without curls, '
                .'drop ears heavily feathered with long hair, very dark round eyes with black rims, black nose, '
                .'plumed tail carried over the back, small longish body, photorealistic, studio quality, natural lighting',

            // M5-R10-43: FCI 253 (S354) — fawn as the anchor (fawn / black / apricot / silver); welfare breed
            // (flat-faced, Breed Watch Category 3, S356): a moderate face with clearly open nostrils, light
            // wrinkles, eyes that do not bulge, a fit body; tail curled over the hip.
            BreedType::Pug => 'A charming, even-tempered Pug dog with a fawn coat, black mask and black velvet ears, '
                .'fine smooth short glossy coat, moderate short blunt square muzzle with a black nose and clearly open nostrils, '
                .'light forehead wrinkles without a heavy over-nose wrinkle, dark round lustrous eyes that are not bulging, '
                .'small rose or button ears, square compact fit body, tail tightly curled over the hip, '
                .'photorealistic, studio quality, natural lighting',

            // M5-R10-44: FCI 156 (S364) / RKC standard (S366) — sable and white as the anchor (sable / tricolour /
            // blue merle, always with the typical white Collie markings); very dense coat with an abundant
            // mane and frill, smooth face, long blunt muzzle, semi-erect ears, natural low tail.
            BreedType::RoughCollie => 'A dignified, friendly Rough Collie dog with a sable and white coat and the typical white collar, '
                .'very dense long straight harsh outer coat with a very abundant mane and frill, smooth face, '
                .'long blunt well-rounded muzzle with a black nose, medium almond-shaped dark brown eyes, '
                .'semi-erect ears with the tips tipping forward, long tail carried low with a slight upward swirl, '
                .'photorealistic, studio quality, natural lighting',

            // M5-R10-45: FCI 264 (S371) / AKC standard (S373) — fawn with a dark mask as the anchor (apricot /
            // fawn / brindle); massive but moderate build, moderate skin and eyelids (Breed Watch points,
            // S375), short broad muzzle with open nostrils, small ears close to the cheeks, natural tail.
            BreedType::Mastiff => 'A calm, dignified Mastiff dog with a fawn coat and a dark mask, dark ears and a black nose, '
                .'short close-lying coat, large massive symmetrical body with a broad square-looking head, '
                .'moderate skin with only a lightly wrinkled forehead, hazel brown eyes with tight eyelids, '
                .'short broad muzzle with open nostrils, small thin ears lying close to the cheeks, natural tail reaching the hocks, '
                .'photorealistic, studio quality, natural lighting',

            // M5-R10-46: FCI 257 (S377) / AKC standard (S380) — red with urajiro as the anchor (red / black and
            // tan / sesame); small, well-balanced spitz, pricked triangular ears, triangular dark eyes, curled tail.
            BreedType::ShibaInu => 'An alert, confident Shiba Inu dog with a red coat and cream-white urajiro on the muzzle sides, cheeks, throat and chest, '
                .'short harsh double coat, small well-balanced muscular spitz body, '
                .'small triangular firmly pricked ears, triangular dark brown eyes, black nose, '
                .'thick tail curled over the back, '
                .'photorealistic, studio quality, natural lighting',

            // M5-R10-47: FCI 146 (S385) / RKC standard (S388) — red wheaten as the anchor (light to red wheaten);
            // well balanced, muscular, agile hound; the ridge with two crowns; black nose, dark eyes.
            BreedType::RhodesianRidgeback => 'An athletic, dignified Rhodesian Ridgeback dog with a short, dense, sleek red wheaten coat of uniform colour, '
                .'well balanced, strong, muscular and agile hound body, never massive, '
                .'a clearly defined ridge of reversed hair along the spine from behind the shoulders to the haunch with two identical crowns, '
                .'medium-sized ears set rather high and carried close to the head, round bright dark eyes, black nose, '
                .'tapering tail of moderate length carried with a slight upward curve, '
                .'photorealistic, studio quality, natural lighting',

            // M5-R10-48: FCI 77 (S396) / AKC-approved standard (S399) — white with red patches as the anchor (white with
            // patches of any colour); the erect-eared Papillon variety (ears like butterfly wings), not the Phalène.
            BreedType::Papillon => 'A happy, alert little Papillon dog, white with red patches, colour covering both ears and over both eyes with a white blaze, '
                .'long, fine, silky, straight single coat with a frill on the chest and feathering on the legs, '
                .'large erect fringed ears with rounded tips carried obliquely like the spread wings of a butterfly, '
                .'dark round eyes with black rims, small black nose, long plumed tail arched over the back, small elegant body, '
                .'photorealistic, studio quality, natural lighting',

            // M5-R10-49: RKC breed standard (S403) — solid black as the anchor ("Black, white, various shades of brown, black
            // and white, brown and white."); the traditional lion clip described by the standard (muzzle and hindquarters clipped).
            BreedType::PortugueseWaterDog => 'A happy, alert Portuguese Water Dog, solid black with a black nose, '
                .'robust, well-balanced, almost square and strongly muscled medium-sized body, '
                .'profuse curly single coat in the traditional lion clip: full coat over the front half, muzzle and hindquarters clipped short, '
                .'heart-shaped thin drop ears, dark round eyes, tail carried in a ring with a plume at the tip, '
                .'photorealistic, studio quality, natural lighting',

            // M5-R10-50: FCI 215 (S410) / RKC breed standard (S412) — pure white is the only adult colour.
            BreedType::BichonFrise => 'A cheerful, lively little Bichon Frise dog, pure white, '
                .'loose, soft corkscrew-curled coat in a natural rounded trim, well-balanced small body, '
                .'very dark round eyes with black rims and dark haloes, round black nose, drooping ears covered with hair, '
                .'plumed tail carried gracefully curved over the back, '
                .'photorealistic, studio quality, natural lighting',

            // M5-R10-51: FCI 50 (S420) / AKC standard (S421) — solid black as the anchor (black, Landseer,
            // brown); large, deep-bodied but balanced, water-resistant double coat, small deep-set eyes with
            // closely fitting eyelids (Breed Watch point, S425), broad deep muzzle, natural tail.
            BreedType::Newfoundland => 'A gentle, dignified Newfoundland dog with a solid black coat, '
                .'flat, water-resistant, moderately long double coat, large deep-bodied muscular body, heavily boned but balanced, '
                .'dark brown small deep-set eyes with closely fitting eyelids, broad deep muzzle with a black nose, '
                .'small triangular ears lying close to the head, natural tail hanging to the hock, '
                .'photorealistic, studio quality, natural lighting',

            // M5-R10-52: FCI 153 (S428) — pure white with black spots as the anchor (black-spotted, liver-spotted);
            // rectangular, strong, muscled body, short shiny coat, spotted hanging ears, fitting eyelids, sabre tail.
            BreedType::Dalmatian => 'A friendly, elegant Dalmatian dog with a pure white coat covered in round, clearly defined black spots, '
                .'short, shiny, hard and dense coat, rectangular, strong and muscular body, '
                .'oval dark eyes with closely fitting eyelids, black nose, hanging spotted ears, '
                .'tail reaching the hock carried in a slight sabre curve, '
                .'photorealistic, studio quality, natural lighting',

            // M5-R10-53: Kennel Club standard (S436) — blue speckled as the anchor (blue, red speckle);
            // strong, compact, symmetrical working dog, smooth weather-resistant double coat, pricked ears, low-set brush tail.
            BreedType::AustralianCattleDog => 'An alert, intelligent Australian Cattle Dog with a blue speckled coat and black and tan markings on the head, '
                .'smooth, short, hard and weather-resistant double coat, strong, compact, symmetrical and muscular body, '
                .'medium oval dark brown eyes, black nose, moderate pricked and moderately pointed ears, '
                .'low-set tail reaching the hock with a slight curve and a good brush, '
                .'photorealistic, studio quality, natural lighting',

            // M5-R10-54: Kennel Club standard (S443) — fawn as the anchor (any colour except merle);
            // elegant, muscular sighthound, fine short coat, rose ears, long tapering tail; healthy lean condition.
            BreedType::Whippet => 'A gentle, alert Whippet with a fawn coat, '
                .'fine, short and close coat, elegant and muscular sighthound build with a graceful outline, deep chest and gently arched loin, '
                .'healthy lean condition, long lean head tapering to the muzzle, oval bright dark eyes, small rose-shaped ears, '
                .'long tapering tail without feathering, '
                .'photorealistic, studio quality, natural lighting',

            // M5-R10-55: FCI standard (S449) — steel grey with brown (liver) patches as the anchor (never black);
            // vigorous, rustic pointing dog, harsh wiry coat with moustache and eyebrows, brown nose, natural tail.
            BreedType::WirehairedPointingGriffon => 'A gentle, alert Wirehaired Pointing Griffon with a steel grey coat with brown (liver) patches, '
                .'harsh, wiry medium-length coat with a soft undercoat, a moustache and bushy eyebrows, '
                .'vigorous, rustic and athletic pointing dog, slightly longer than tall, strong limbs, '
                .'long square muzzle with a brown nose, large rounded dark-yellow eyes, medium-sized flat ears set level with the eyes, '
                .'natural tail carried horizontally, '
                .'photorealistic, studio quality, natural lighting',

            // M5-R10-56: FCI standard No. 263 (S458) — solid brown as the anchor (never black, no white except a small chest
            // spot); powerful working water retriever, thick short wavy coat with a woolly undercoat, yellowish or amber eyes.
            BreedType::ChesapeakeBayRetriever => 'A friendly, alert Chesapeake Bay Retriever with a solid brown coat, '
                .'thick, short, slightly wavy coat with a dense woolly undercoat, '
                .'powerful, athletic working water retriever with a strong, deep chest, size and substance not excessive, '
                .'broad round skull, muzzle about as long as the skull, tapering, clear yellowish or amber eyes, small ears hanging loosely, '
                .'natural tail of medium length, straight or slightly curved, '
                .'photorealistic, studio quality, natural lighting',

            // M5-R10-57: FCI standard No. 212 (S464) — pure white as the anchor (never beige, never blue eyes; cream and
            // white and biscuit are the other standard colours); elegant medium-sized Arctic spitz, the "Samoyed smile".
            BreedType::Samoyed => 'A friendly, alert Samoyed with a pure white coat, '
                .'abundant, thick, dense double coat standing off the body with a silver sheen and a ruff around the neck, '
                .'elegant, medium-sized Arctic spitz, strong and agile, never clumsy, '
                .'strong muzzle about as long as the skull, black lips slightly upturned at the corners in the "Samoyed smile", black nose, '
                .'dark brown almond-shaped eyes with black rims, small, thick, erect triangular ears slightly rounded at the tips, '
                .'plumed tail carried curved forward over the back, '
                .'photorealistic, studio quality, natural lighting',

            // M5-R10-58: Kennel Club standard (S473) — black as the anchor (wheaten and brindle are the other standard
            // colours; no other colour, no white patches); thick-set, short-legged terrier with a long head.
            BreedType::ScottishTerrier => 'A friendly, alert Scottish Terrier with a black coat, '
                .'harsh, dense, wiry close-lying double coat, neatly trimmed with the usual beard, eyebrows and leg furnishings, '
                .'small, thick-set, short-legged terrier, sturdy, agile and alert in carriage, '
                .'long head with a nearly flat skull, skull and foreface of equal length, large black nose, '
                .'dark brown almond-shaped eyes set under the eyebrows, small, neat, pointed erect ears set on top of the skull, '
                .'tail of moderate length, thick at the root, carried upright, '
                .'photorealistic, studio quality, natural lighting',

            // M5-R10-59: FCI standard No. 99 (S478) — silver grey as the anchor (roe and mouse grey are the other standard
            // shades; grey only, never blue, brown or tan markings); short-haired variety, natural undocked tail.
            BreedType::Weimaraner => 'A friendly, alert short-haired Weimaraner with a silver grey coat, '
                .'short, strong, very dense, smooth-lying coat, '
                .'medium to large, sinewy and very muscular working pointer, functional and athletic, '
                .'long muzzle, large nose of dark flesh colour merging into grey, amber eyes, broad, fairly long ears set on high, '
                .'natural undocked tail hanging down in repose, '
                .'photorealistic, studio quality, natural lighting',

            // M5-R10-60: Kennel Club standard (S485) — fawn as the anchor (black, blue, cream, red, white or any of these
            // broken with white are the other standard colours; never merle, brindle or tan markings); slender but healthy.
            BreedType::ItalianGreyhound => 'A friendly, alert Italian Greyhound with a fawn coat, '
                .'short, fine, glossy coat over fine, supple skin, '
                .'a Greyhound in miniature, more slender in all proportions, elegant and graceful, slender but healthy, '
                .'long, flat, narrow skull with a slight stop, fine long muzzle, dark nose, rather large bright eyes, '
                .'small rose-shaped ears folded back, low-set long fine tail carried low, '
                .'photorealistic, studio quality, natural lighting',

            // M5-R10-61: Royal Kennel Club standard (S494) — solid black as the anchor (pepper and salt with a dark mask and
            // black and silver are the other standard colours); natural ears and tail, never cropped or docked.
            BreedType::GiantSchnauzer => 'A friendly, alert Giant Schnauzer with a solid black coat, '
                .'harsh, wiry, dense coat with bushy eyebrows and a beard, '
                .'powerfully built, robust and sinewy, almost square, '
                .'strong, long head with a flat forehead, blunt wedge-shaped muzzle, black nose, dark oval eyes, '
                .'natural uncropped V-shaped ears folding forward, natural undocked sabre-shaped tail, '
                .'photorealistic, studio quality, natural lighting',

            // M5-R10-62: FCI standard No. 84 (S501) — black and tan as the anchor (liver and tan and red are the other
            // standard colours); welfare (RKC Breed Watch Category 2, S502): moderate skin, healthy eyelids.
            BreedType::Bloodhound => 'A gentle, calm Bloodhound with a black and tan coat, '
                .'short, dense, weatherproof coat, '
                .'large, powerful scent hound with moderate loose skin, never exaggerated wrinkles, '
                .'long head with moderate folds, black nose, healthy dark brown eyes with normal eyelids, '
                .'long, thin, velvety low-set ears, long strong tail set high, '
                .'photorealistic, studio quality, natural lighting',

            // M5-R10-63: FCI standard No. 344 (S507) — red fawn with a black mask as the anchor (pinto, brindle and white are
            // other standard colours; never merle or liver); natural erect ears and curled tail.
            BreedType::Akita => 'A dignified, calm Akita (American type) with a red fawn coat and a black mask, '
                .'thick double coat with a harsh outer coat standing somewhat off the body, '
                .'large, sturdy, well balanced dog with heavy bone, '
                .'broad head forming a blunt triangle, deep muzzle, black nose, small dark brown eyes, '
                .'small, strongly erect ears, large well-furnished tail curled over the back, '
                .'photorealistic, studio quality, natural lighting',

            // M5-R10-64: FCI 38 (S514) / RKC (S516) — red with white markings as the anchor (the first
            // colour of the game list); the Cardigan has always been undocked (RKC S515): fox-brush tail.
            BreedType::CardiganWelshCorgi => 'An alert, steady Cardigan Welsh Corgi dog with a red coat and white markings on the neck, chest and legs, '
                .'short to medium hard-textured weatherproof coat, erect, rather large ears with slightly rounded tips, '
                .'fox-like head, dark eyes, black nose, sturdy body of moderate length with a level back and enough ground clearance, '
                .'long natural tail like a fox\'s brush, carried low, '
                .'photorealistic, studio quality, natural lighting',

            // M5-R10-65: FCI 98 (S520) / RKC (S522) / AKC (S523) — liver roan with liver patches as the anchor (the first
            // colour of the game list, accepted by every standard); natural undocked tail (RKC S522 undocked description).
            BreedType::GermanWirehairedPointer => 'An alert, biddable German Wirehaired Pointer dog with a liver roan coat, solid liver patches and a liver head, '
                .'harsh, wiry, flat-lying coat with a short beard and bushy eyebrows, medium-sized high-set ears, '
                .'hazel to dark brown eyes, liver nose, long strong muzzle, athletic medium-large body slightly longer than tall, '
                .'natural undocked tail reaching to the hocks, '
                .'photorealistic, studio quality, natural lighting',

            // M5-R10-66: RKC standard (S530) / FCI 61 (S528) — short-haired variety, red mantle with white markings and a
            // dark mask as the anchor (the first colour of the game list); welfare (Breed Watch S531): tight eyelids, moderate lips.
            BreedType::SaintBernard => 'A calm, kindly Saint Bernard dog with a short, dense, close-lying red and white coat, '
                .'red mantle with white muzzle, blaze, collar, chest, feet and tail tip and a dark mask, '
                .'giant, well-proportioned powerful body with sound hindquarters, broad head with a black nose, '
                .'moderate lips and tight, healthy eyelids, medium-sized dark brown eyes, medium ears lying close to the cheeks, '
                .'long heavy tail carried low, '
                .'photorealistic, studio quality, natural lighting',

            // M5-R10-67: FCI 76 (S537) / RKC standard (S539) — brindle as the anchor (the first colour of the game list);
            // natural rose ears and tail; a moderate head with a visible muzzle (never flat-faced).
            BreedType::StaffordshireBullTerrier => 'A bold, affectionate Staffordshire Bull Terrier dog with a smooth, short, close brindle coat, '
                .'muscular, compact, well-balanced body of great strength for its size, '
                .'short, deep head with a broad skull, pronounced cheek muscles, a distinct stop and a short but clearly visible muzzle, '
                .'black nose with open nostrils, round dark eyes looking straight ahead, small rose or half-pricked ears, '
                .'medium-length, low-set tapering natural tail carried rather low, '
                .'photorealistic, studio quality, natural lighting',

            // M5-R10-68: FCI 7 (S546) / RKC standard (S548) — black saddle and tan as the anchor (the first colour of the game
            // list); natural V-shaped ears and an undocked tail.
            BreedType::AiredaleTerrier => 'An alert, confident Airedale Terrier dog with a hard, dense, wiry tan coat and a black saddle over the back, '
                .'top of the neck and top of the tail, large, muscular, fairly cobby terrier body with straight legs, '
                .'long flat head with a strong, well-filled muzzle, short beard and a black nose, small dark eyes full of terrier expression, '
                .'small V-shaped ears folded to the side, natural undocked tail set on high and carried gaily, '
                .'photorealistic, studio quality, natural lighting',

            // M5-R10-70: FCI 345 (S558) — white predominant with tan markings as the anchor (the first colour of the game
            // list); smooth coat, button / dropped ears and a natural undocked tail.
            BreedType::RussellTerrier => 'A lively, alert Jack Russell (Russell) Terrier dog with a smooth, weatherproof, predominantly white coat '
                .'and tan markings on the head and ears, small, strong, active and lithe working terrier body of medium length, '
                .'black nose, small dark almond-shaped eyes with a keen expression, small button ears folded forward, '
                .'natural undocked tail carried erect, photorealistic, studio quality, natural lighting',

            // M5-R10-71: FCI 157 (S566) — fawn with a black mask as the anchor (the first colour of the game list); a moderate
            // muzzle with open nostrils (PDSA S568 BOAS), natural ears and tail.
            BreedType::Bullmastiff => 'A powerful, calm Bullmastiff dog with a short, hard fawn coat and a black muzzle mask toning off towards the eyes, '
                .'large, symmetrical and strong but not cumbersome body, large square skull, moderately short broad muzzle with clearly open nostrils, '
                .'dark medium-sized eyes with tight eyelids, V-shaped ears folded back, natural tail reaching the hocks, '
                .'photorealistic, studio quality, natural lighting',

            // M5-R10-72: FCI 288 (S571) — Hairless variety, pink skin with dark spots as the anchor (the first colour of the
            // game list); healthy bare skin (PetMD S574), natural crest, socks and plume.
            BreedType::ChineseCrested => 'A small, graceful Chinese Crested dog of the Hairless variety with smooth, healthy pink skin with dark grey spots, '
                .'a long, soft, silky white crest on the head, white hairy socks on the feet and a flowing white plume on the tail, '
                .'fine-boned elegant body, large erect ears with a light fringe, very dark almond-shaped eyes, lean slightly tapering muzzle, '
                .'photorealistic, studio quality, natural lighting',

            // M5-R10-73: FCI 312 (S577) — red with the usual white markings as the anchor (the first colour of the game
            // list); medium-length water-repellent double coat, feathered tail, amber eyes.
            BreedType::NovaScotiaDuckTollingRetriever => 'A medium-sized, compact and well-muscled Nova Scotia Duck Tolling Retriever with a red double coat of medium length, '
                .'lighter feathering, a white blaze, white chest, white feet and a white tail tip, '
                .'triangular ears set high with a very slightly erect base, almond-shaped amber eyes, a nose blending with the coat, '
                .'a broad, luxuriant, heavily feathered tail, alert and agile expression, '
                .'photorealistic, studio quality, natural lighting',

            // M5-R10-75: Kennel Club standard (S584) — wheaten as the anchor (the first colour of the game list); natural,
            // shaggy weather-resistant double coat, darker ears and muzzle, small erect ears, short gaily carried tail.
            BreedType::CairnTerrier => 'A small, agile, workmanlike Cairn Terrier with a profuse, harsh, weather-resistant wheaten double coat of natural, shaggy look, '
                .'darker ears and muzzle, a small head with a broad skull and well-furnished face, shaggy eyebrows over dark hazel eyes, '
                .'small pointed erect ears, a black nose, a short well-furnished tail carried gaily, alert and fearless expression, '
                .'photorealistic, studio quality, natural lighting',

            // M5-R10-76: FCI-Standard N° 11 (S590) — white as the anchor (the first colour of the game list); egg-shaped head,
            // small erect ears, narrow triangular dark eyes, short flat glossy coat.
            BreedType::BullTerrier => 'A strongly built, muscular, well balanced Bull Terrier with a short, flat, glossy pure white coat, '
                .'a long, strong, egg-shaped head with no stop and a profile curving gently down to a black nose, '
                .'small narrow triangular dark eyes, small thin ears held erect, a short low-set tail carried horizontally, keen and determined expression, '
                .'photorealistic, studio quality, natural lighting',

            // M5-R10-77: FCI-Standard N° 185 (S594) — self-coloured deer red as the anchor (the first colour of the game list);
            // a small, elegant reduced image of the German Pinscher, natural ears and tail.
            BreedType::MiniaturePinscher => 'A small, elegant, square-built Miniature Pinscher with a short, dense, smooth, shiny self-coloured deer red coat, '
                .'dark oval eyes with black eyelids, a black nose, natural uncropped ears, a natural undocked tail carried in a sabre curve, lively and self-assured expression, '
                .'photorealistic, studio quality, natural lighting',

            // M5-R10-78: FCI-Standard N° 137 (S599) — pure white as the anchor (the first colour of the game list); a giant,
            // imposing yet elegant mountain dog, thick flat coat with a ruff, small triangular ears, double hind dewclaws.
            BreedType::PyreneanMountainDog => 'An imposing, strongly built but elegant Pyrenean Mountain Dog with a thick, flat, fairly long pure white coat and a ruff at the neck, '
                .'rather small almond-shaped amber-brown eyes with black rims, a totally black nose, fairly small triangular ears lying flat at eye level, '
                .'a long well-plumed tail carried low, calm and contemplative expression, '
                .'photorealistic, studio quality, natural lighting',

            // M5-R10-79: RKC standard (S611) / FCI-Standard N° 40 (S609) — a medium-sized, compact, upstanding terrier with a
            // soft, silky, clear wheaten single coat in loose waves; natural tail.
            BreedType::SoftCoatedWheatenTerrier => 'A medium-sized, compact, upstanding Soft Coated Wheaten Terrier with a soft, silky, clear wheaten single coat falling in loose waves, '
                .'hair falling forward over the eyes, a strong square muzzle with a large black nose, clear dark hazel eyes with black rims, '
                .'small V-shaped ears folded at skull level, a natural tail carried gaily but never over the back, happy and confident expression, '
                .'photorealistic, studio quality, natural lighting',

            // M5-R10-80: FCI-Standard N° 160 (S616) / RKC standard (S618) — the largest and tallest sighthound, rough-coated, of great
            // size and commanding appearance; small rose ears, long tail carried low.
            BreedType::IrishWolfhound => 'A giant, very tall Irish Wolfhound, the largest sighthound, muscular yet gracefully built, with a rough, hard, wiry coat, '
                .'longer wiry hair over the eyes and a beard under the jaw, a long level head with a black nose, dark oval eyes, '
                .'small rose ears folded back, a long tail slightly curved at the end and carried low, gentle and calm expression, '
                .'photorealistic, studio quality, natural lighting',

            // M5-R10-81: FCI-Standard N° 286 (S626) / AKC standard (S627) — a stocky, muscular terrier of great strength for its size;
            // short glossy coat; natural uncropped rose / half-prick ears; natural tail, not docked.
            BreedType::AmericanStaffordshireTerrier => 'A medium-sized, stocky, muscular American Staffordshire Terrier giving the impression of great strength for its size, '
                .'with a short, close, glossy coat, a medium-length head, deep through, with pronounced cheek muscles and a black nose, '
                .'dark round eyes set far apart, natural uncropped ears held rose or half prick, a short low-set natural tail tapering to a point, '
                .'friendly and alert expression, photorealistic, studio quality, natural lighting',

            // M5-R10-82: FCI-Standard N° 298 (S631) / RKC standard (S633) — a squarely built, small to medium-sized, rustic water dog;
            // woolly coat of tight ring-shaped curls, evenly clipped, never styled; brown nose; never black.
            BreedType::LagottoRomagnolo => 'A small to medium-sized, squarely built, powerful Lagotto Romagnolo of rustic appearance, '
                .'with a dense woolly coat of tight ring-shaped curls all over the body, evenly clipped to a natural outline, curly facial furnishings, '
                .'a brown nose, round ochre to hazel eyes, medium triangular hanging ears covered in curls, a tapering tail carried scimitar-like, '
                .'lively and affectionate expression, photorealistic, studio quality, natural lighting',

            // M5-R10-83: FCI-Standard N° 243 (S638) — a powerful, substantially built Arctic sledge dog; thick coarse guard coat;
            // grey and white with a cap and face markings; brown almond eyes, never blue; plume tail over the back.
            BreedType::AlaskanMalamute => 'A large, powerful and substantially built Alaskan Malamute with a deep chest, '
                .'a thick coarse double coat in grey and white with a grey cap and white face markings and a white underbody, '
                .'a broad deep head, brown almond-shaped eyes, erect triangular ears slightly rounded at the tips, a well-furred plume tail carried over the back, '
                .'friendly and dignified expression, photorealistic, studio quality, natural lighting',

            // M5-R10-84: FCI-Standard N° 43 (S643) — a lightly built, finely boned primitive hunting dog, high on its legs;
            // short, sleek coat; chestnut red and white; wrinkled forehead, pricked ears, tail curled tightly over the back.
            BreedType::Basenji => 'A lightly built, finely boned, elegant Basenji standing high on its legs, '
                .'a short, sleek, very fine coat in chestnut red and white with white feet, chest and tail tip, '
                .'a flat, well-chiselled head with fine wrinkles on the forehead, dark almond-shaped eyes, small pointed erect ears, a tail curled tightly over the back, '
                .'alert and poised expression, photorealistic, studio quality, natural lighting',

            // M5-R10-85: AKC standard (S650) — a compact, well-muscled small terrier; short, smooth, shiny coat; pied black, tan
            // and white; smooth blunt wedge head; upright ears; natural tail (docking is not shown).
            BreedType::RatTerrier => 'A compact, well-muscled small Rat Terrier with a deep chest, strong shoulders and powerful legs, '
                .'a short, smooth, shiny coat, pied black, tan and white with large black patches and tan points on a white body, '
                .'a smooth blunt wedge-shaped head, upright ears, small oval dark brown eyes, a natural long tail, '
                .'keen and alert expression, photorealistic, studio quality, natural lighting',

            // M5-R10-86: FCI-Standard N° 58 (S653) — a sturdy, heavy-boned tricolour draught dog; short-to-medium double coat;
            // black with symmetrical tan and white markings (the only standard colour).
            BreedType::GreaterSwissMountainDog => 'A large, sturdy, heavy-boned and well-muscled Greater Swiss Mountain Dog with a deep chest, '
                .'a short-to-medium dense glossy double coat, tricolour: black with symmetrical rich tan markings above the eyes, on the cheeks, forechest and legs '
                .'and a white blaze, muzzle, chest, feet and tail tip, a flat broad skull with a strong straight muzzle, almond-shaped hazel brown eyes, '
                .'medium triangular ears hanging close to the cheeks, a heavy tail hanging to the hocks, '
                .'calm and friendly expression, photorealistic, studio quality, natural lighting',
            // M5-R10-87: FCI-Standard N° 309 (S663) — a compact, square, medium-sized dog with a short, harsh, bristly coat in
            // one solid colour; welfare breed (Breed Watch S666) → moderate wrinkles, eyes open.
            BreedType::SharPei => 'A compact, square, medium-sized Shar Pei with a very short, harsh, bristly coat in one solid colour, '
                .'moderate loose skin with a few wrinkles on the forehead and withers only, eyes clearly open, '
                .'a broad flat skull with a broad, padded muzzle and a large nose, very small thick triangular ears folded forward, '
                .'a thick high-set tail curled over the back, calm and alert expression, photorealistic, studio quality, natural lighting',
            // M5-R10-88: KC breed standard (S671) / FCI-Standard N° 80 (S669) — a cobby, square toy dog with a harsh, wiry rough
            // coat; flat-faced welfare breed (PetMD S672) → a moderate short face, open nostrils.
            BreedType::BrusselsGriffon => 'A small, cobby, square Brussels Griffon toy dog with a harsh, wiry rough coat with a beard and whiskers, '
                .'clear red or black and tan without white markings, a fairly large rounded head with a moderate short muzzle (not extreme), '
                .'a visible black nose with clearly open nostrils, very dark round eyes that do not bulge, small semi-erect natural ears, '
                .'a natural high-set tail, lively and alert expression, photorealistic, studio quality, natural lighting',
            // M5-R10-89: FCI-Standard N° 120 (S675) / RKC standard (S677) / AKC standard (S680) — a racy, athletic gundog,
            // rich chestnut red with no black, flat silky coat with long feathering, natural tail.
            BreedType::IrishSetter => 'A racy, balanced, athletic Irish Setter gundog, rich chestnut red with no black, '
                .'a flat silky coat of moderate length with long feathering on the ears, legs, belly and tail, '
                .'a long lean head with a moderately deep, fairly square muzzle, dark hazel eyes with a kind expression, '
                .'low-set ears hanging in a neat fold, a natural tail of moderate length set low, friendly and lively expression, '
                .'photorealistic, studio quality, natural lighting',
            // M5-R10-90: FCI-St. N°331 (S682) / AKC standard (S686) — a large, powerfully built livestock-guarding dog, one
            // colour (fawn to wolf sable) with a black mask, natural pendant ears and a long tail curled at the tip.
            BreedType::AnatolianShepherdDog => 'A large, upstanding, powerfully built Anatolian Shepherd Dog livestock guardian, '
                .'a one-coloured fawn coat with a black mask over the muzzle and dark ears, a short to medium dense double coat '
                .'slightly longer on the neck, a broad head with a blunt muzzle, almond-shaped dark brown eyes with black rims, '
                .'medium triangular natural pendant ears, a long tail carried low with a curl at the tip, calm and observant expression, '
                .'photorealistic, studio quality, natural lighting',
            // M5-R10-91: FCI-Standard N° 207 (S690) / KC standard (S692) — a small, lion-like toy dog with a moderately long,
            // straight coat and a mane; flat-faced welfare breed (PDSA S693) → a moderate short face with an evident muzzle, open nostrils.
            BreedType::Pekingese => 'A small, lion-like, moderately thick-set Pekingese toy dog, a moderately long straight coat with a mane '
                .'to the shoulders and feathering on the ears, legs and tail (not excessive), red-gold with a black mask, a fairly large broad head '
                .'with a moderate short face and an evident muzzle (not extreme), a visible black nose with clearly open nostrils and no heavy wrinkle over the nose, '
                .'clear round dark eyes that do not bulge, heart-shaped feathered drop ears, a tail set high and curved over the back, '
                .'dignified and alert expression, photorealistic, studio quality, natural lighting',
            // M5-R10-92: FCI-Standard N° 205 (S696) — a compact, lion-like spitz with a stand-off rough coat; moderate muzzle and
            // open, healthy eyes (entropion is a PDSA health point, S700).
            BreedType::ChowChow => 'A compact, short-coupled, lion-like Chow Chow spitz dog, a profuse, dense, straight stand-off rough coat '
                .'with a full mane around the head and neck (not excessive in length), solid red, a broad flat skull with a broad muzzle of moderate length '
                .'(not a flat face) and a large black nose, dark oval eyes that are clean and open, small thick erect ears tilting forward, '
                .'a tail set high and carried well over the back, proud and dignified expression, photorealistic, studio quality, natural lighting',
            // M5-R10-93: FCI-Standard N° 16 (S703) — a strong, square, shaggy sheepdog; grey body with a white head, neck and
            // forequarters; natural (undocked) tail.
            BreedType::OldEnglishSheepdog => 'A strong, square, symmetrical Old English Sheepdog, a profuse, harsh, shaggy coat (not curly) '
                .'covering the whole body, grey body and hindquarters with a white head, neck, forequarters and underbelly, a capacious square head '
                .'with a strong, square muzzle and a large black nose, dark eyes partly hidden by the fringe, small ears carried flat to the head, '
                .'a natural, well-feathered tail, gentle and even-tempered expression, photorealistic, studio quality, natural lighting',
            // M5-R10-94: FCI-Standard N° 97 (S246) — the Wolfsspitz / Keeshond: grey-shaded stand-off coat with a thick mane,
            // spectacles, small upright ears, bushy tail over the back.
            BreedType::Keeshond => 'A compact, medium-sized Keeshond (Wolfsspitz), a long, straight stand-off double coat with a thick mane, '
                .'grey-shaded (silver-grey with black hair tips), a dark muzzle and ears, delicately pencilled spectacles around the eyes, '
                .'a wedge-shaped foxy head with a small black nose, dark almond eyes, small pointed upright ears, '
                .'a very bushy tail rolled over the back, alert and lively expression, photorealistic, studio quality, natural lighting',
            // M5-R10-95: FCI-Standard N° 182 (S712) — pepper and salt with a dark facial mask as the anchor (pure black is the
            // other standard colour); natural ears and tail, never cropped or docked.
            BreedType::StandardSchnauzer => 'A lively, alert Standard Schnauzer with a pepper and salt (banded grey) coat and a dark facial mask, '
                .'harsh, wiry, dense coat with arched bushy eyebrows and a beard, '
                .'medium sized, strong and stocky, nearly square, '
                .'strong, long head with a blunt wedge-shaped muzzle, black nose, dark oval eyes, '
                .'natural uncropped V-shaped ears folding forward, natural undocked sabre-shaped tail, '
                .'photorealistic, studio quality, natural lighting',
            // M5-R10-96: FCI-Standard N° 283 (S722) — white is the only standard colour (slight light grey / lemon shadings on
            // the ears at most); the long cotton coat is never trimmed except the feet (RKC S723).
            BreedType::CotonDeTulear => 'A happy, lively Coton de Tulear with a pure white, long, very soft cotton-textured coat standing away from the body, '
                .'small and slightly longer than high, '
                .'short triangular head with a slightly rounded skull, black nose, round dark eyes with black rims, '
                .'high-set pendulous ears covered with white hair, low-set well-feathered tail curved over the back, '
                .'photorealistic, studio quality, natural lighting',
            // M5-R10-97: FCI-Standard N° 2 (S730) — an elegant gundog, blue belton (white flecked with black), long silky
            // slightly wavy coat with feathering, natural tail.
            BreedType::EnglishSetter => 'An elegant, clean-outlined English Setter gundog of medium height, blue belton: a white coat evenly flecked with black ticking, '
                .'a slightly wavy, long silky coat with well-feathered breeches, forelegs, belly and tail, '
                .'a long head with a moderately deep, fairly square muzzle and a black nose, bright, mild dark brown oval eyes, '
                .'low-set ears of moderate length hanging in neat folds, a natural slightly curved tail of medium length carried level with the back, '
                .'gentle and friendly expression, photorealistic, studio quality, natural lighting',
            // M5-R10-98: FCI-Standard N° 227 (S738) — a small, sturdy, heavily coated Tibetan companion dog, golden (first
            // standard colour), moderate muzzle about one-third of the head (not flat-faced), tail carried over the back.
            BreedType::LhasaApso => 'A small, well-balanced, sturdy Lhasa Apso, slightly longer than high, golden coat, '
                .'a long, heavy, straight, hard top coat falling to the ground with a moderate undercoat, never impeding movement, '
                .'heavy head furnishings falling over the eyes with whiskers and a beard, a moderate muzzle about one-third of the head length with a black nose, '
                .'dark oval medium-size eyes, pendant heavily feathered ears, a high-set well-feathered tail carried over the back, '
                .'alert, steady expression, photorealistic, studio quality, natural lighting',
            // M5-R10-100: FCI-Standard N° 116 (S755) — a powerful, stocky molossoid, mahogany fawn (first standard colour);
            // welfare breed (short muzzle, S756 / S759) → moderate muzzle with clearly open nostrils, no heavy wrinkles.
            BreedType::DogueDeBordeaux => 'A large, powerful, stocky and athletic Dogue de Bordeaux with a broad, deep chest, mahogany fawn coat with a brown mask, '
                .'a fine, short, soft coat, a large broad head with a moderately short, broad muzzle, a broad nose matching the mask with clearly open nostrils and only moderate wrinkles, '
                .'oval hazel to dark brown eyes with tight eyelids, relatively small hanging ears slightly darker than the coat, a natural tail thick at the base and carried low, '
                .'calm, balanced expression, photorealistic, studio quality, natural lighting',
            // M5-R10-101: FCI-Standard N° 121 (S761) — a bright, active, elegant retriever, solid black (first standard colour).
            BreedType::FlatCoatedRetriever => 'A bright, active, elegant Flat-Coated Retriever of medium height, solid black, '
                .'with a dense, glossy coat of fine to medium texture lying as flat as possible and well-feathered legs and tail, '
                .'a long, nicely moulded head with a flat skull, a slight stop and long, strong jaws, a nose of good size with open nostrils, '
                .'medium-size dark brown eyes with an intelligent expression, small ears set close to the side of the head, '
                .'a short, straight natural tail carried gaily but never much above the back, '
                .'friendly, optimistic expression, photorealistic, studio quality, natural lighting',
            // M5-R10-102: FCI-Standard N° 10 (S768) — a small, active working terrier, grizzle and tan (first standard colour).
            BreedType::BorderTerrier => 'A small, narrow-bodied, active Border Terrier, grizzle and tan, '
                .'with a harsh, dense, wiry and somewhat broken close-lying coat with a close undercoat, '
                .'an otter-like head with a moderately broad skull, a short, strong, dark muzzle and a black nose, '
                .'dark eyes with a keen expression, small V-shaped ears dropping forward close to the cheek, '
                .'a moderately short natural tail, thick at the base and tapering, carried gaily but not curled over the back, '
                .'alert, game expression, photorealistic, studio quality, natural lighting',
            // M5-R10-103: FCI-Standard N° 145 (S783) — a large, strong, muscular yet elegant dog, lion yellow with a black mask (first standard colour).
            BreedType::Leonberger => 'A large, strong, muscular yet elegant Leonberger, lion yellow with a black mask, '
                .'with a medium soft to coarse, long, close-fitting double coat, a mane on the neck and chest, feathered front legs and ample breeches, '
                .'a head deeper than broad and elongated, a moderate stop, a rather long muzzle with a slightly arched nasal bridge and a black nose, '
                .'medium-size oval brown eyes, medium pendant ears set high and hanging close to the head, '
                .'a long, very well furnished natural tail hanging straight down, '
                .'calm, friendly, confident expression, photorealistic, studio quality, natural lighting',
            // M5-R10-104: RKC standard (S788) / FCI Standard N° 44 (S790) — large and solid, unexaggerated, black and tan (first standard colour), natural ears.
            BreedType::Beauceron => 'A large, solid, unexaggerated, powerful and muscular Beauceron without heaviness, black and tan, '
                .'pure black with rich squirrel-red tan markings over the eyes, on the muzzle, chest and lower legs, '
                .'a short, rough, thick coat lying close to the body, a well-chiselled head with a slight stop and a black nose, '
                .'dark brown oval eyes, natural dropped ears, never cropped, '
                .'a long natural tail carried low with a slight J-shaped hook at the end, double dewclaws on the hind legs, '
                .'calm, confident, frank expression, photorealistic, studio quality, natural lighting',
            // M5-R10-105: FCI Standard No 191 via KUSA (S797) — short compact body, dark grey brindle (grey and brindle = the first standard colours), natural ears and tail.
            BreedType::BouvierDesFlandres => 'A powerful, short-bodied and compact Bouvier des Flandres with strong, well-muscled limbs, without clumsiness, dark grey brindle, '
                .'a coarse, dry, matt, slightly tousled coat about 6 cm long with a dense undercoat, a moustache, a full beard and upstanding eyebrows, '
                .'a flat skull, a broad, powerful muzzle and a black nose, dark eyes, '
                .'natural ears set high with the flaps falling flat against the cheeks, never cropped, a natural whole tail, never docked, '
                .'calm, thoughtful, fearless expression, photorealistic, studio quality, natural lighting',
            // M5-R10-106: FCI Standard No 193 (S802) — tall, lean sighthound, white with red patches (the portrait default), natural tail.
            BreedType::Borzoi => 'A tall, lean and strong, aristocratic Borzoi, rather high-legged with a fairly narrow body and a deep chest, white with red patches, '
                .'a long, silky, light, wavy coat with feathering on the neck, chest, legs and tail, '
                .'a long, narrow head with a large black nose, large almond-shaped dark brown eyes with black rims, '
                .'small, thin ears folded back along the neck, a long sabre-shaped feathered natural tail carried low, '
                .'calm, gentle, alert expression, photorealistic, studio quality, natural lighting',
            // M5-R10-107: RKC standard (S806) / FCI-Standard N° 206 (S808) — a small, elegant, square toy dog with a profuse silky coat;
            // flat-faced welfare breed (PetMD S809) → a moderate short face with a visible muzzle and open nostrils.
            BreedType::JapaneseChin => 'A small, elegant, compact and square Japanese Chin toy dog, a profuse, long, straight, silky coat '
                .'with feathering on the ears, neck, thighs and tail and short hair on the face, black and white, a fairly large rounded head (never domed) '
                .'with a moderate short, wide face and a visible muzzle (not extreme), a black nose with clearly open nostrils, '
                .'large round dark eyes set wide apart that do not bulge, small V-shaped feathered ears set high, a feathered tail plumed over the back, '
                .'gentle, lively, astonished expression, photorealistic, studio quality, natural lighting',
            // M5-R10-108: FCI-Standard N° 72 (S812) — one of the smallest terriers, wiry coat with a ruff, erect ears; red (first standard colour).
            BreedType::NorwichTerrier => 'A small, low, keen, compact and sturdy Norwich Terrier, a hard, wiry, straight close-lying red coat '
                .'with a thick undercoat, longer and rougher on the neck forming a ruff that frames the face, a slightly rounded wide skull, '
                .'a wedge-shaped strong muzzle with a black nose, small oval dark keen eyes, erect medium-sized ears with pointed tips, '
                .'a natural tail of moderate length carried erect, alert, fearless, lovable expression, photorealistic, studio quality, natural lighting',
            // M5-R10-109: FCI-Standard N° 359 (S819) — a small Bull Terrier with a downfaced, egg-shaped head; pure white (first standard colour).
            BreedType::MiniatureBullTerrier => 'A small, strongly built, muscular, well balanced and active Miniature Bull Terrier with a short, flat, glossy pure white coat, '
                .'a downfaced, egg-shaped head with no stop and a profile curving down to a black nose, '
                .'small narrow triangular very dark eyes, small thin ears held stiffly erect, a short low-set tail carried horizontally, '
                .'keen, determined, fun-loving expression, photorealistic, studio quality, natural lighting',

            // M5-R10-110: FCI-Standard N° 83 (S825) — small lupoid sheepdog, black only, ruff / mane / culottes, erect small ears.
            BreedType::Schipperke => 'A small, lupoid, very solidly and squarely built Schipperke, an abundant, thick, straight, harsh solid black coat '
                .'forming a ruff, a mane, a frill and culottes, short hair on the head, a wedge-shaped fox-like head with a pronounced but not '
                .'exaggerated stop and a black nose, small dark brown almond-shaped lively eyes, erect, very small, pointed triangular ears set high, '
                .'a natural tail, alert, lively, mischievous expression, photorealistic, studio quality, natural lighting',

            // M5-R10-111: FCI standard No. 15 (S313, S831) — long-haired Tervueren variety, fawn with black overlay and a pronounced
            // black mask (the preferred colour); erect triangular ears, natural plumed tail.
            BreedType::BelgianTervuren => 'A medium-sized, harmoniously proportioned, elegant and powerful Belgian Tervuren dog (Belgian Shepherd, long-haired variety) '
                .'with a long, smooth fawn coat with black overlay and a pronounced black mask, a full ruff around the neck, breeches and a plumed tail, '
                .'short hair on the head and lower legs, rather small high-set triangular erect ears, medium slightly almond-shaped dark brown eyes, '
                .'a long wedge-shaped muzzle, natural tail reaching the hock carried low, watchful expression, '
                .'photorealistic, studio quality, natural lighting',

            // M5-R10-112: AKC standard (S835) — well-balanced athletic toy terrier, tricolour (white body, black head with tan
            // markings), short satiny coat, erect V-shaped ears; natural tail (UKC S838 does not penalise a full tail).
            BreedType::ToyFoxTerrier => 'A tiny, well-balanced, athletic Toy Fox Terrier with a short, satiny, shiny coat, a predominantly white body '
                .'and a black head with sharply defined tan markings on the cheeks, lips and eye dots, an elegant wedge-shaped head with a black nose, '
                .'erect, pointed, inverted V-shaped ears set high, clear bright dark eyes, a natural tail set high and held erect, alert, spirited expression, '
                .'photorealistic, studio quality, natural lighting',

            // M5-R10-113: FCI-Standard N° 6 (S841) — a stylish, symmetrical large setter, black and tan (the only standard
            // colour), flat coat of moderate length with silky feathering, low-set thin ears; natural tail.
            BreedType::GordonSetter => 'A stylish, symmetrical Gordon Setter gundog with galloping lines, black and tan: a deep, shining coal-black coat '
                .'with chestnut-red tan markings above the eyes, on the muzzle, throat, chest, legs and under the tail, '
                .'a flat coat of moderate length with long silky feathering on the ears, chest, legs and tail, '
                .'a long head with a long muzzle and a large, broad black nose, bright dark brown eyes with a keen, intelligent expression, '
                .'thin, low-set ears of medium size lying close to the head, a natural straight or slightly curved tail carried level or below the back, '
                .'kindly, dignified expression, photorealistic, studio quality, natural lighting',

            // M5-R10-114: FCI-Standard N° 228 (S849) — a tall, dignified long-coated sighthound; "All colours, except merle"
            // (the portrait default gold with a black mask); never clipped; natural tail with a ring at the end.
            BreedType::AfghanHound => 'A tall, elegant Afghan Hound sighthound giving an impression of strength and dignity, head held proudly, '
                .'golden with a black mask: a long, very fine, silky coat on the ribs, flanks and legs with a short, close saddle along the back, '
                .'a long, refined head with a long muzzle and a black nose, dark eyes with an aloof, far-seeing expression, '
                .'low-set ears carried close to the head and covered with long silky hair, large feet covered in long hair, '
                .'a natural tail set low with a ring at the end, photorealistic, studio quality, natural lighting',

            // M5-R10-115: FCI-Standard N° 236 (S855) — a compact, keenly alert toy terrier; blue and tan only (silver / fawn
            // topknot); coat follows the body outline (never floor-length); ears free from long hair; natural tail.
            BreedType::AustralianSilkyTerrier => 'A small, compact, keenly alert Australian Silky Terrier toy terrier, slightly longer than tall, '
                .'silver blue and tan: a straight, flat, fine, glossy silky coat parted along the back that follows the body outline and never touches the floor, '
                .'rich tan legs and face with a silver or fawn topknot, a moderate-length head with a black nose, small dark oval eyes, '
                .'small pricked V-shaped ears free from long hair, a natural tail carried erect, photorealistic, studio quality, natural lighting',

            // M5-R10-116: FCI-Standard N° 339 (S864) — a workmanlike, active and agile working terrier without exaggeration; white
            // or predominantly white with tan, lemon or black markings (colour preferably on the head / root of the tail); natural tail.
            BreedType::ParsonRussellTerrier => 'A small, workmanlike, active and agile Parson Russell Terrier working terrier, slightly longer than tall and built for stamina, '
                .'predominantly white with tan markings on the head and at the root of the tail: a harsh, dense, close smooth or broken coat, '
                .'a wedge-shaped head with a flat skull and a black nose, dark almond-shaped eyes with a keen expression, '
                .'small V-shaped ears dropping forward, a natural undocked tail carried well up, photorealistic, studio quality, natural lighting',

            // M5-R10-117: FCI-Standard N° 169 (S871) — active and lively, bone and strength in small compass, never cloddy or coarse;
            // white predominates with black, black and tan or tan markings; dense, very wiry coat; natural (undocked) tail.
            BreedType::WireFoxTerrier => 'A small, active and lively Wire Fox Terrier, bone and strength in small compass, short-backed and never cloddy or coarse, '
                .'white with black and tan markings: a dense, very wiry broken coat with a short, softer undercoat, '
                .'a long flat skull, a strong muzzle with a black nose and the typical furnishings, dark moderately small eyes full of fire, '
                .'small V-shaped ears folded forward close to the cheeks, a natural undocked tail set high and carried erect, photorealistic, studio quality, natural lighting',

            // M5-R10-119: FCI-Standard N° 71 (S888) — compact, elegant and sound with substance; jet black and rich mahogany tan
            // with clearly divided markings; close, smooth, short and glossy coat; natural V-shaped ears, natural tapering tail.
            BreedType::ManchesterTerrier => 'A compact, elegant and sound Manchester Terrier with substance, a sleek terrier with a slightly arched back, '
                .'jet black and rich mahogany tan with clearly divided markings: tan muzzle, tan spots on the cheeks and above the eyes, tan legs with black toes, '
                .'a close, smooth, short and glossy coat, a long wedge-shaped head with a black nose, small dark sparkling almond-shaped eyes, '
                .'small natural V-shaped ears hanging close to the head, a short natural tail tapering to a point, photorealistic, studio quality, natural lighting',

            // M5-R10-121: FCI-Standard N° 209 (S904) — sturdy, medium-sized, long-haired, square outline; golden (one of the named
            // standard colours); profuse, fine, long double coat; pendant V-shaped feathered ears; tail curled over the back.
            BreedType::TibetanTerrier => 'A sturdy, medium-sized Tibetan Terrier of generally square outline, a long-haired companion dog, '
                .'golden coat, a profuse, fine, long double coat, straight or slightly waved, falling over the eyes and face, '
                .'a strong muzzle with a black nose, large round dark brown eyes, pendant V-shaped ears heavily feathered, '
                .'a natural well-feathered tail carried in a curl over the back, photorealistic, studio quality, natural lighting',

            // M5-R10-122: FCI-Standard N° 158 (S912 / S913) — strongly built, upstanding sighthound of generous proportions; brindle
            // (one of the named standard colours); fine, close coat; small rose ears; long, low-carried, slightly curved tail.
            BreedType::Greyhound => 'A strongly built, upstanding Greyhound of generous proportions, a tall sighthound in healthy lean condition, '
                .'brindle coat, a fine, close, short coat, a long lean head with a dark nose, bright oval dark eyes, '
                .'small rose-shaped ears folded back, a deep chest and arched loin, a long natural tail carried low and slightly curved, photorealistic, studio quality, natural lighting',

            // M5-R10-123: FCI-Standard N° 234 (S924) — ancient primitive dog, standard-size hairless variety; solid black skin
            // (dark skin preferred); wedge-shaped head, straight muzzle; long, large, erect ears; long thin tapering natural tail.
            BreedType::Xoloitzcuintli => 'An elegant, lean, standard-size hairless Xoloitzcuintli (Mexican Hairless Dog), an ancient primitive dog in healthy condition, '
                .'smooth hairless solid black skin with a little short coarse hair on the top of the head, a wedge-shaped head with a straight muzzle and a dark nose, '
                .'almond-shaped dark eyes, long, large, erect ears of fine texture, a long thin natural tail tapering to the tip, healthy unburnt skin, photorealistic, studio quality, natural lighting',

            // M5-R10-124: FCI-Standard N° 165 (S935) — solid, robust, square-built pointing dog; white with orange markings
            // (the portrait default of the standard colours); rough coat with eyebrows, moustache and beard; natural tail.
            BreedType::SpinoneItaliano => 'A solid, robust and vigorous Spinone Italiano, a square-built Italian pointing dog with powerful bone in healthy lean working condition, '
                .'white coat with orange markings, a rough, dense, harsh coat of medium length with thick eyebrows, a moustache and a beard, a long head with a large nose, '
                .'large, almost round ochre eyes, practically triangular low-carried ears, a natural thick tail carried horizontally, photorealistic, studio quality, natural lighting',

            // M5-R10-125: FCI-Standard N° 1 (S943) — symmetrical, lissom pointing dog; liver and white (the portrait default of
            // the four usual colours); fine short coat with a sheen; slightly dish-faced muzzle; natural tail.
            BreedType::Pointer => 'A symmetrical, well-built Pointer, a strong but lissom English pointing dog with an outline of graceful curves in healthy lean working condition, '
                .'liver and white coat, a fine, short, hard, smooth coat with a decided sheen, a slightly dish-faced muzzle with a dark nose and wide nostrils, '
                .'bright, kindly hazel eyes, thin, fairly high-set ears lying close to the head, a natural medium-length tail carried level with the back, photorealistic, studio quality, natural lighting',

            // M5-R10-126: FCI-Standard N° 238 (S949) — medium-sized Hungarian herding dog; black (the portrait default of the
            // seven standard colours); dense, shiny, wavy coat; high-set prick ears; natural tail.
            BreedType::Mudi => 'A medium-sized Mudi, an agile Hungarian herding dog with a wedge-shaped head and a topline sloping towards the rear, in lean working condition, '
                .'solid black coat, a dense, shiny, wavy or slightly curled coat of medium length with short smooth hair on the head and the front of the legs, '
                .'dark almond-shaped eyes, high-set prick ears of reverse V-shape covered with abundant hair, a natural tail set at medium height, photorealistic, studio quality, natural lighting',

            // M5-R10-127: FCI-Standard N°78 (S955) — smart, workmanlike, compact terrier; black and tan (FCI "for preference", the
            // portrait default of the two standard colours); wiry, hard, close coat; small V-shaped ears carried forward; natural tail.
            BreedType::WelshTerrier => 'A small, square Welsh Terrier, a smart, workmanlike, well-balanced and compact terrier, '
                .'black and tan coat with a black jacket and rich tan head, legs and underparts, a wiry, hard, very close and abundant coat with the typical furnishings on the muzzle and legs, '
                .'small, dark, well-set eyes, a black nose, small V-shaped ears carried forward close to the cheek, a natural tail carried erect, photorealistic, studio quality, natural lighting',

            // M5-R10-128: FCI-Standard N° 242 (S960) — a typical Spitz, compact and squarely built; grey (the only standard colour);
            // thick, coarse, medium-length coat; small pointed erect ears; tail tightly curled over the back.
            BreedType::NorwegianElkhound => 'A medium-sized Norwegian Elkhound, a typical spitz with a compact, short, squarely built body and a wedge-shaped head, '
                .'grey coat with black-tipped outer hairs, a lighter silver-grey chest, belly and legs and a darker muzzle and ears, a thick, coarse, abundant medium-length coat with a soft undercoat, '
                .'dark brown eyes, a black nose, small pointed firmly erect ears, a tail tightly curled over the back, photorealistic, studio quality, natural lighting',

            // M5-R10-129: Official Standard (AKC wording, S967) + UKC (S968) — small to medium, smoothly muscled, active terrier;
            // hairless variety, parti-coloured pink skin with black spots (the portrait default; never albino / merle); V-shaped
            // erect ears; natural tail, never docked.
            BreedType::AmericanHairlessTerrier => 'A small to medium-sized hairless American Hairless Terrier, a smoothly muscled, active terrier slightly longer than tall, '
                .'smooth hairless parti-coloured pink skin with black spots, only whiskers and a few guard hairs on the eyebrows and muzzle, a solid-coloured nose, '
                .'round, expressive, obliquely set brown eyes, V-shaped erect ears set at the outside edge of the skull, a natural undocked tail carried in an upward curve, healthy unburnt skin, photorealistic, studio quality, natural lighting',

            // M5-R10-130: FCI-Standard N° 231 (S980) — small, active and alert, slightly longer than tall; golden (all colours except
            // merle permitted); silky coat of moderate length lying flat; pendant feathered ears; plumed tail curled over the back.
            BreedType::TibetanSpaniel => 'A small, active and alert Tibetan Spaniel, a well balanced companion dog slightly longer in body than tall, '
                .'golden coat, a silky top coat of moderate length lying rather flat with a mane on the neck, a medium-length blunt muzzle with a black nose, '
                .'dark brown oval expressive eyes, medium-sized pendant ears set fairly high and well feathered, '
                .'a richly plumed tail carried in a curl over the back, photorealistic, studio quality, natural lighting',

            // M5-R10-131: FCI-Standard N° 327 (S985) — large, robust, very athletic, slightly long body, large head, deep chest;
            // black (or black with intermingling grey hair); rough thick double coat with eyebrows, moustache and beard; hanging ears.
            BreedType::BlackRussianTerrier => 'A large, robust and very athletic Black Russian Terrier, a powerful working dog with a slightly long body, a large head and a deep chest, '
                .'solid black coat, a rough, thick, slightly waved double coat with abundant eyebrows, moustache and beard, a large black nose, '
                .'dark oval eyes, medium-sized triangular hanging ears set high, '
                .'a thick natural undocked sabre-shaped tail, photorealistic, studio quality, natural lighting',

            // M5-R10-132: FCI-Standard N° 197 (S993) — large, heavy, massive, bulky; short hard dense coat; loose skin with folds
            // on the head (welfare, RKC Breed Watch Category 3: moderate folds, tight eyelids, open nostrils); grey; natural ears and tail.
            BreedType::NeapolitanMastiff => 'A large, heavy and massive Neapolitan Mastiff, a bulky molosser with a broad flat skull and a deep chest, '
                .'solid grey coat, a short, hard, dense coat, loose skin with moderate folds on the head and a moderate dewlap, '
                .'tight eyelids, a clearly visible muzzle with a dark grey nose and open nostrils, small natural triangular ears, '
                .'a thick natural tail hanging in a sabre curve, photorealistic, studio quality, natural lighting',

            // M5-R10-133: FCI-Standard N° 189 (S1003) — smaller than medium, strongly built spitz-type herder; profuse long harsh
            // double coat with a mane; black and tan (portrait default of six common colours); erect ears; natural tail.
            BreedType::FinnishLapphund => 'A medium-sized, strongly built Finnish Lapphund, a Nordic spitz-type reindeer herder slightly longer than tall, '
                .'black and tan coat, a profuse long harsh outer coat with a dense undercoat and a mane, '
                .'a broad head with a strong straight muzzle, dark brown oval eyes, medium triangular erect ears, '
                .'a natural tail with profuse long hair curved over the back, photorealistic, studio quality, natural lighting',

            // M5-R10-134: FCI-Standard N° 272 (S1010) — one of the smallest terriers, wiry coat, V-shaped drop ears; red (first standard colour).
            BreedType::NorfolkTerrier => 'A small, low, keen, compact and strong Norfolk Terrier with a short back and good bone, a hard, wiry, straight close-lying red coat, '
                .'longer and rougher on the neck and shoulders, dark oval keen eyes, a black nose, medium-sized V-shaped drop ears slightly rounded at the tip '
                .'dropping forward close to the cheek, a natural tail of moderate length carried jauntily, alert, fearless, lovable expression, '
                .'photorealistic, studio quality, natural lighting',

            // M5-R10-135: FCI standard No. 15 (S313, S831) — long-haired Groenendael variety, uniform black; erect triangular ears,
            // natural plumed tail.
            BreedType::BelgianSheepdog => 'A medium-sized, harmoniously proportioned, elegant and powerful Belgian Sheepdog (Groenendael, the long-haired '
                .'black Belgian Shepherd) with a long, smooth, uniformly black coat, a full ruff around the neck and forechest, breeches and a plumed tail, '
                .'short hair on the head and lower legs, rather small high-set triangular erect ears, medium slightly almond-shaped dark brown eyes, '
                .'a long wedge-shaped muzzle with a black nose, natural tail reaching the hock carried low, watchful expression, '
                .'photorealistic, studio quality, natural lighting',

            // M5-R10-136: FCI-Standard N° 202 (S1023) — white with orange markings (the portrait default), short glossy coat,
            // long pendant ears, pink to flesh-coloured nose (never black), natural tail.
            BreedType::BraccoItaliano => 'A large, strong, harmonious and powerful Bracco Italiano (Italian pointing dog) with a short, dense, glossy '
                .'white coat with orange markings, long low-set pendant ears reaching the tip of the nose, gentle ochre eyes, a large flesh-coloured '
                .'nose, a long head with a slightly arched muzzle, a deep chest, natural tail carried horizontally, calm, intelligent expression, '
                .'photorealistic, studio quality, natural lighting',

            // M5-R10-137: FCI-Standard N° 184 (S1030) — black and tan (the portrait default), short smooth shiny coat,
            // natural V-shaped drop ears (never cropped), natural tail.
            BreedType::GermanPinscher => 'A medium-sized, smooth-haired, square and elegant German Pinscher with proud carriage, a short, dense, shiny '
                .'lacquer black coat with red-brown tan markings, dark oval eyes with black eyelids, a black nose, a strong elongated head, '
                .'natural high-set V-shaped drop ears close to the cheeks, natural tail in a sabre carriage, lively, alert, self-assured expression, '
                .'photorealistic, studio quality, natural lighting',

            // M5-R10-138: FCI-Standard N°9 (S1035) — blue (the portrait default), thick linty coat standing out from the skin,
            // nearly white silky topknot, low-set filbert-shaped ears, tapering curved tail.
            BreedType::BedlingtonTerrier => 'A small, graceful, lithe and muscular Bedlington Terrier with a lamb-like look, a narrow, deep, rounded '
                .'pear-shaped head with a nearly white silky topknot, a thick, linty, crisp blue coat standing well out from the skin, small bright '
                .'deep-set dark eyes, a black nose, low-set filbert-shaped ears hanging flat to the cheeks, a moderate tapering curved tail, '
                .'gentle, alert, confident expression, photorealistic, studio quality, natural lighting',

            // M5-R10-139: FCI-Standard N° 3 (S1043) — blue (the portrait default), soft, plentiful, wavy coat, plenty of hair on the
            // head with a beard, thin V-shaped ears carried forward, thin tail carried erect; never black, tan or white as an adult.
            BreedType::KerryBlueTerrier => 'A medium-sized, upstanding, well-knit and muscular Kerry Blue Terrier with a long lean head, plenty of '
                .'hair on the head and a full beard, a soft, dense, wavy blue-grey coat, dark keen eyes, a black nose with large nostrils, thin '
                .'V-shaped ears carried forward close to the head, a thin tail set high and carried erect, alert, keen, confident expression, '
                .'photorealistic, studio quality, natural lighting',
            // M5-R10-140: FCI-Standard N° 139 (S1051) — red (the portrait default), dense wiry broken coat lying flat, slight
            // beard, small V-shaped ears dropping forward, small dark eyes, black nose, natural tail; never any other colour.
            BreedType::IrishTerrier => 'A medium-sized, active, lively, lithe and wiry Irish Terrier with a graceful racy outline, a long flat '
                .'head with a slight beard, a dense, wiry, broken whole-coloured red coat lying flat, small dark eyes, a black nose, small '
                .'V-shaped ears dropping forward close to the cheek, a natural tail set rather high and carried gaily, alert, bold expression, '
                .'photorealistic, studio quality, natural lighting',
            // M5-R10-141: breed standard printed by Dogs NSW (S1061) — dark blue thickly mottled with black spots, black head and
            // ears, tan markings (the portrait default), long low-set ears, dark brown eyes, black nose, tail carried high.
            BreedType::BluetickCoonhound => 'A large, speedy and well-muscled Bluetick Coonhound with a neat, compact body, a short, glossy '
                .'coat that is dark blue and thickly mottled with black spots, a predominantly black head and ears, tan markings over the '
                .'eyes, on the cheeks and chest, long thin low-set ears with a slight roll, rather large round dark brown eyes with a pleading '
                .'hound expression, a large black nose, a long, broad, square muzzle with flews, a tail carried high with a forward half-moon '
                .'curve, photorealistic, studio quality, natural lighting',
            // M5-R10-142: FCI-Standard N° 126 (S1062) — rich red and white only, straight flat silky coat with moderate feathering,
            // small vine-leaf ears hanging close to the cheeks, hazel or dark eyes, natural feathered tail carried low.
            BreedType::WelshSpringerSpaniel => 'A medium-sized, symmetrical, compact Welsh Springer Spaniel built for endurance, not leggy, '
                .'a straight, flat, silky, dense rich red and white coat with moderate feathering on the legs, comparatively small '
                .'vine-leaf-shaped ears set moderately low and hanging close to the cheeks, hazel or dark eyes, a medium-length, fairly '
                .'square muzzle, a natural feathered tail carried low, never above the back, kindly, merry expression, '
                .'photorealistic, studio quality, natural lighting',
            // M5-R10-143: FCI-Standard N° 12 (S1070) — white predominates with black and tan, tan or black markings (or all white);
            // straight, flat, smooth, hard, dense coat; small V-shaped ears dropping forward; natural tail carried gaily.
            BreedType::SmoothFoxTerrier => 'A small, active and lively Smooth Fox Terrier, bone and strength in small compass, short-backed and never cloddy or coarse, '
                .'white with black and tan markings: a straight, flat, smooth, hard and dense short coat, '
                .'a flat, moderately narrow skull, a strong muzzle with a black nose, dark, moderately small, nearly circular eyes, '
                .'small V-shaped ears dropping forward close to the cheeks, a natural undocked tail set on rather high and carried gaily, photorealistic, studio quality, natural lighting',
            // M5-R10-144: FCI-Standard N° 271 (S1076) — slate grey, reddish-fawn, black, blue, all shades of grey, brown and sandy with or
            // without white markings, never merle; long, flat, harsh, shaggy double coat that is never trimmed.
            BreedType::BeardedCollie => 'A lean, active Bearded Collie, strongly made but not heavy, slate grey with white markings: '
                .'a long, flat, harsh and shaggy double coat with a soft close undercoat, untrimmed, a long beard on the chin, '
                .'large, soft, affectionate eyes set widely apart, medium-sized drooping ears, a large square black nose, '
                .'a low-set tail carried low with an upward swirl at the tip, bright, enquiring expression, photorealistic, studio quality, natural lighting',
            // M5-R10-145: FCI-Standard N° 269 (S1085) — a graceful, symmetrical sighthound of great speed and endurance;
            // the feathered variety; colours of the AKC standard (S1091), fawn = the portrait default; natural long tail.
            BreedType::Saluki => 'A graceful, symmetrical Saluki sighthound giving an impression of great speed and endurance, fawn: '
                .'a smooth, soft, silky coat with feathering on the legs, the back of the thighs and the ears, '
                .'a long, narrow head with a black nose, dark to hazel, large oval eyes that are not prominent, '
                .'long, high-set ears covered with long silky hair, hanging close to the skull, a deep, moderately narrow chest, '
                .'a long, low-set tail carried naturally in a curve and well feathered underneath, photorealistic, studio quality, natural lighting',
            // M5-R10-146: FCI-Standard N° 105 (S1094) — a medium-sized French water dog with a thick, woolly, curly coat
            // in its natural state and a beard; colours of the FCI standard, black = the portrait default; natural tail.
            BreedType::Barbet => 'A medium-sized Barbet French water dog, solid black: '
                .'a long, thick, woolly and curly coat covering the whole body in a natural, untrimmed state, a beard on the chin, '
                .'a broad rounded skull with hair falling onto the bridge of the nose, a quite square muzzle covered by long hair, a broad black nose, '
                .'round dark brown eyes, low-set, long, flat, wide ears covered by long hair hanging in strands, '
                .'a low-set tail slightly raised with a slight hook at the tip, photorealistic, studio quality, natural lighting',
            // M5-R10-147: FCI-Standard N° 289 (S1100) — a sturdy Nordic herding spitz slightly under medium size with erect
            // ears and a curled tail; red with white markings = the portrait default; natural tail.
            BreedType::IcelandicSheepdog => 'A slightly under medium-sized Icelandic Sheepdog Nordic herding spitz, red with white markings: '
                .'a sturdy, slightly rectangular body, a thick, weather-resistant double coat with a soft undercoat, '
                .'a white blaze, collar, chest, socks and tail tip, a gentle, happy expression, '
                .'almond-shaped dark brown eyes, erect, medium-sized triangular ears with slightly rounded tips, '
                .'a high-set bushy tail curled over and touching the back, photorealistic, studio quality, natural lighting',

            // Unreachable: generateInitialPetDna() refuses non-dogs.
            BreedType::DomesticCat, BreedType::MaineCoon, BreedType::BritishShorthair, BreedType::Ragdoll, BreedType::SiberianCat, BreedType::NorwegianForestCat, BreedType::Bengal => throw new \InvalidArgumentException("No DNA v1 prompt for {$breed->value}."),
        };
    }

    /**
     * @return array<string, string>
     */
    private function buildVisualTraits(BreedType $breed, int $seed): array
    {
        $variantIndex = $seed % 3;

        return match ($breed) {
            BreedType::Mutt => [
                'color_scheme' => match ($variantIndex) {
                    0 => 'golden brown with white patches',
                    1 => 'black and tan with white chest',
                    2 => 'cream and brown mixed',
                },
                'eye_color' => 'amber',
                'fur_texture' => 'short and smooth',
                'markings' => match ($variantIndex) {
                    0 => 'white blaze on chest',
                    1 => 'white paws and tail tip',
                    2 => 'brown mask around eyes',
                },
            ],
            BreedType::BorderCollie => [
                'color_scheme' => match ($variantIndex) {
                    0 => 'classic black and white',
                    1 => 'black white and tan tri-color',
                    2 => 'blue merle and white',
                },
                'eye_color' => 'brown',
                'fur_texture' => 'medium-length double coat',
                'markings' => match ($variantIndex) {
                    0 => 'white blaze on face and white collar',
                    1 => 'full white chest and white socks',
                    2 => 'merle patches on body',
                },
            ],
            // M5-R10: FCI 122 (S48) colours black / yellow / liver-chocolate only; a
            // small white chest spot is permissible; no other markings.
            BreedType::LabradorRetriever => [
                'color_scheme' => match ($variantIndex) {
                    0 => 'solid yellow',
                    1 => 'solid black',
                    2 => 'solid chocolate',
                },
                'eye_color' => 'brown',
                'fur_texture' => 'short dense coat with a weather-resistant undercoat',
                'markings' => match ($variantIndex) {
                    0 => 'no markings',
                    1 => 'a small white spot on the chest',
                    2 => 'no markings',
                },
            ],
            // M5-R10-02: FCI 111 (S63) any shade of gold or cream, neither red nor
            // mahogany; RKC (S66) a few white hairs on the chest only, permissible.
            BreedType::GoldenRetriever => [
                'color_scheme' => match ($variantIndex) {
                    0 => 'rich gold',
                    1 => 'light gold',
                    2 => 'cream',
                },
                'eye_color' => 'dark brown',
                'fur_texture' => 'flat or wavy feathered coat with a dense water-resisting undercoat',
                'markings' => match ($variantIndex) {
                    0 => 'no markings',
                    1 => 'a few white hairs on the chest',
                    2 => 'no markings',
                },
            ],
            // M5-R10-03: RKC standard (S79) "The only correct colours are: Brindle;
            // Fawn; Pied;" — never merle / blue (S78); smooth coat without undercoat (S76).
            BreedType::FrenchBulldog => [
                'color_scheme' => match ($variantIndex) {
                    0 => 'fawn',
                    1 => 'brindle',
                    2 => 'pied (white with fawn patches)',
                },
                'eye_color' => 'dark brown',
                'fur_texture' => 'short smooth glossy coat',
                'markings' => match ($variantIndex) {
                    0 => 'no markings',
                    1 => 'no markings',
                    2 => 'white body with fawn patches',
                },
            ],
            // M5-R10-04: FCI (S95) "black with reddish-brown, brown and yellow to light
            // grey markings"; RKC (S97) standard colours incl. sable and black — never white.
            BreedType::GermanShepherd => [
                'color_scheme' => match ($variantIndex) {
                    0 => 'black and tan',
                    1 => 'sable',
                    2 => 'solid black',
                },
                'eye_color' => 'dark brown',
                'fur_texture' => 'dense double coat',
                'markings' => match ($variantIndex) {
                    0 => 'black saddle with tan legs and face',
                    1 => 'darker tips and mask',
                    2 => 'no markings',
                },
            ],
            // M5-R10-05: FCI (S103) / RKC (S106) colours Blenheim, Tricolour, Ruby,
            // Black and Tan — "Any other colour or combination of colours unacceptable."
            BreedType::CavalierKingCharlesSpaniel => [
                'color_scheme' => match ($variantIndex) {
                    0 => 'Blenheim (rich chestnut on pearly white)',
                    1 => 'tricolour (black and white with tan)',
                    2 => 'ruby (whole rich red)',
                },
                'eye_color' => 'dark brown',
                'fur_texture' => 'long silky coat with feathering',
                'markings' => match ($variantIndex) {
                    0 => 'chestnut patches well broken up on white',
                    1 => 'tan markings over the eyes and on the cheeks',
                    2 => 'no markings',
                },
            ],
            // M5-R10-06: FCI (S111) / RKC (S114) colours — "No other colours are
            // permissible. Tip of stern white."
            BreedType::Beagle => [
                'color_scheme' => match ($variantIndex) {
                    0 => 'tricolour (black, tan and white)',
                    1 => 'tan and white',
                    2 => 'lemon and white',
                },
                'eye_color' => 'dark brown',
                'fur_texture' => 'short, dense, weatherproof',
                'markings' => match ($variantIndex) {
                    0 => 'black saddle, tan head, white legs, chest and tail tip',
                    1 => 'tan patches on white, white tail tip',
                    2 => 'pale lemon patches on white, white tail tip',
                },
            ],
            // M5-R10-07: FCI (S118) colours — "Solid colour: black, white, brown, grey,
            // fawn."; not of solid colour / white marks = disqualification.
            BreedType::StandardPoodle => [
                'color_scheme' => match ($variantIndex) {
                    0 => 'solid black',
                    1 => 'solid white',
                    2 => 'solid brown',
                },
                'eye_color' => 'dark brown',
                'fur_texture' => 'dense, curly, short even trim',
                'markings' => 'no markings',
            ],
            // M5-R10-08: RKC standard (S126) colours — red, black or chocolate with tan
            // markings; no white (small chest patch tolerated); never dapple (S125).
            BreedType::Dachshund => [
                'color_scheme' => match ($variantIndex) {
                    0 => 'red',
                    1 => 'black and tan',
                    2 => 'chocolate and tan',
                },
                'eye_color' => 'dark brown',
                'fur_texture' => 'dense, short, smooth',
                'markings' => match ($variantIndex) {
                    0 => 'no white markings',
                    1, 2 => 'tan points, no white',
                },
            ],
            // M5-R10-09: FCI (S131) colours blue merle, black, red merle, red — with or without
            // white and/or tan markings; white within the standard's limits (no body splashes).
            BreedType::AustralianShepherd => [
                'color_scheme' => match ($variantIndex) {
                    0 => 'blue merle',
                    1 => 'black',
                    2 => 'red merle',
                },
                'eye_color' => match ($variantIndex) {
                    0 => 'blue',
                    1, 2 => 'brown',
                },
                'fur_texture' => 'medium-length, straight to wavy, moderate mane',
                'markings' => 'white collar, chest and legs with copper points',
            ],
            // M5-R10-10: FCI (S136) colours fawn, black, havana brown (tobacco, reddish brown,
            // white also standard) — patches in these colours or tan markings allowed; never merle.
            BreedType::Havanese => [
                'color_scheme' => match ($variantIndex) {
                    0 => 'fawn',
                    1 => 'black',
                    2 => 'havana brown',
                },
                'eye_color' => 'dark brown',
                'fur_texture' => 'very long, soft, wavy',
                'markings' => match ($variantIndex) {
                    0, 2 => 'solid colour',
                    1 => 'small white patches on chest and paws',
                },
            ],
            // M5-R10-11: FCI / RKC (S142, S145) — white only ("Any other colour or combination
            // of colours unacceptable"); the variants differ in coat texture only.
            BreedType::WestHighlandWhiteTerrier => [
                'color_scheme' => 'pure white',
                'eye_color' => 'dark brown',
                'fur_texture' => match ($variantIndex) {
                    0 => 'harsh, straight, about 5 cm, soft close undercoat',
                    1 => 'harsh, straight, slightly fuller on the head',
                    2 => 'harsh, straight, neatly tidied',
                },
                'markings' => 'none',
            ],
            // M5-R10-12: FCI / RKC (S150, S153) — tricolour only ("Any other colour or
            // combination of colours unacceptable"); the variants differ in coat texture only.
            BreedType::BerneseMountainDog => [
                'color_scheme' => 'tricolour: jet black, rich tan and white',
                'eye_color' => 'dark brown',
                'fur_texture' => match ($variantIndex) {
                    0 => 'long, shining and straight',
                    1 => 'long, shining and slightly wavy',
                    2 => 'long and silky with a bright natural sheen',
                },
                'markings' => 'symmetrical white blaze, white muzzle band and white chest; tan on cheeks, above the eyes and on the legs',
            ],
            // M5-R10-13: FCI / RKC (S158, S161) — black, grey, agouti, sable, red and white;
            // never merle or brindle; eyes brown or blue (one of each acceptable).
            BreedType::SiberianHusky => [
                'color_scheme' => match ($variantIndex) {
                    0 => 'grey and white',
                    1 => 'black and white',
                    2 => 'red and white',
                },
                'eye_color' => match ($variantIndex) {
                    0, 1 => 'blue',
                    2 => 'brown',
                },
                'fur_texture' => 'double, medium-length, well furred',
                'markings' => 'white face mask, white chest, legs and underside',
            ],
            // M5-R10-19: FCI 147 (S166) — one standard colour, black and tan; never white markings.
            // The variants differ in the shade of tan only (rich tan / rust / mahogany, S166 / S170).
            BreedType::Rottweiler => [
                'color_scheme' => match ($variantIndex) {
                    0 => 'black with rich tan markings',
                    1 => 'black with rust markings',
                    2 => 'black with mahogany markings',
                },
                'eye_color' => 'dark brown',
                'fur_texture' => 'short, coarse, dense and flat',
                'markings' => 'clearly defined tan on the cheeks, muzzle, throat, chest and legs and above each eye',
            ],
            // M5-R10-20: RKC standard (S178) "Whole colours are red, fawn, white." + brindle / pied;
            // never black, black and tan (S175) or merle (S179).
            BreedType::Bulldog => [
                'color_scheme' => match ($variantIndex) {
                    0 => 'red and white',
                    1 => 'fawn brindle',
                    2 => 'pied (white with red patches)',
                },
                'eye_color' => 'very dark brown',
                'fur_texture' => 'fine, short, close and smooth',
                'markings' => match ($variantIndex) {
                    0 => 'white blaze, chest and feet',
                    1 => 'no markings',
                    2 => 'white body with red patches',
                },
            ],
            // M5-R10-21: AKC standard (S186) solid liver / liver and white / solid black / black and
            // white; never tan, red, orange, lemon or solid white (S186).
            BreedType::GermanShorthairedPointer => [
                'color_scheme' => match ($variantIndex) {
                    0 => 'liver roan',
                    1 => 'solid liver',
                    2 => 'black roan',
                },
                'eye_color' => 'dark brown',
                'fur_texture' => 'short, dense, rough and hard',
                'markings' => match ($variantIndex) {
                    0 => 'solid liver head with liver patches on a ticked body',
                    1 => 'no markings',
                    2 => 'solid black head with black patches on a ticked body',
                },
            ],
            // M5-R10-22: FCI / RKC (S190, S193) — dark steel blue and tan only (never fawn,
            // bronze, parti-colour or merle); the variants differ in coat length only.
            BreedType::YorkshireTerrier => [
                'color_scheme' => 'dark steel blue and rich tan',
                'eye_color' => 'dark',
                'fur_texture' => match ($variantIndex) {
                    0 => 'long, perfectly straight, glossy and silky',
                    1 => 'medium-long, straight and silky',
                    2 => 'long, straight and silky with a parting down the back',
                },
                'markings' => 'tan head, chest and legs; darker blue tail',
            ],
            // M5-R10-23: FCI 343 (S197) colours only — never black-and-tan (AKC S200), never large
            // white patches; a small white patch on the chest is acceptable (S197).
            BreedType::CaneCorso => [
                'color_scheme' => match ($variantIndex) {
                    0 => 'solid black',
                    1 => 'solid grey (blue)',
                    2 => 'black brindle',
                },
                'eye_color' => 'dark',
                'fur_texture' => 'short, shiny and very dense',
                'markings' => 'none, or a small white patch on the chest',
            ],
            // M5-R10-24: FCI 39 (S202) self colours only, with or without white markings on legs,
            // brisket and neck — never merle, blue or mostly white.
            BreedType::PembrokeWelshCorgi => [
                'color_scheme' => match ($variantIndex) {
                    0 => 'red',
                    1 => 'sable',
                    2 => 'fawn',
                },
                'eye_color' => 'brown',
                'fur_texture' => 'medium-length, straight, with a dense undercoat',
                'markings' => 'white markings on the legs, chest and neck',
            ],
            // M5-R10-25: FCI 143 (S207) — black or brown with rust red tan markings; never white
            // markings, blue, fawn or merle.
            BreedType::Dobermann => [
                'color_scheme' => match ($variantIndex) {
                    0 => 'black and rust',
                    1 => 'brown and rust',
                    2 => 'black and rust',
                },
                'eye_color' => 'dark brown',
                'fur_texture' => 'short, hard, smooth and tight-lying',
                'markings' => 'clearly defined rust red tan markings on the muzzle, cheeks, eyebrows, chest and legs',
            ],
            // M5-R10-26: RKC (S217) "Fawn or brindle." with a black mask; white markings never
            // more than a third; never all white, black or merle.
            BreedType::Boxer => [
                'color_scheme' => match ($variantIndex) {
                    0 => 'fawn with a black mask',
                    1 => 'brindle with a black mask',
                    2 => 'fawn with a black mask',
                },
                'eye_color' => 'dark brown',
                'fur_texture' => 'short, glossy, smooth and tight to the body',
                'markings' => match ($variantIndex) {
                    0 => 'black mask on the muzzle',
                    1 => 'black mask on the muzzle',
                    2 => 'black mask and small white markings on the chest and paws',
                },
            ],
            // M5-R10-27: FCI 183 (S221) pepper and salt, black/silver, black; white is not drawn
            // (AKC S225 disqualifies it); never white patches or merle.
            BreedType::MiniatureSchnauzer => [
                'color_scheme' => match ($variantIndex) {
                    0 => 'pepper and salt',
                    1 => 'black and silver',
                    2 => 'pepper and salt',
                },
                'eye_color' => 'dark',
                'fur_texture' => 'harsh, wiry and dense with bushy eyebrows and a beard',
                'markings' => match ($variantIndex) {
                    0 => 'dark facial mask',
                    1 => 'silver eyebrows, muzzle, chest and legs',
                    2 => 'lighter grey beard, eyebrows and legs',
                },
            ],
            // M5-R10-28: parti-colours only (RKC S232 "All colours permissible except merle"; FCI S229
            // white blaze / white tail tip in parti-colours); never merle.
            BreedType::ShihTzu => [
                'color_scheme' => match ($variantIndex) {
                    0 => 'gold and white',
                    1 => 'black and white',
                    2 => 'gold and white',
                },
                'eye_color' => 'dark',
                'fur_texture' => 'long, dense and straight with a moderate undercoat',
                'markings' => match ($variantIndex) {
                    0 => 'white blaze on the forehead and white tail tip',
                    1 => 'white blaze, chest and paws',
                    2 => 'gold ears and white face',
                },
            ],
            // M5-R10-29: colours both standards list (FCI S239 / RKC S242); never merle, never a
            // white blaze or collar.
            BreedType::GreatDane => [
                'color_scheme' => match ($variantIndex) {
                    0 => 'fawn',
                    1 => 'brindle',
                    2 => 'harlequin',
                },
                'eye_color' => 'dark',
                'fur_texture' => 'very short, smooth and glossy',
                'markings' => match ($variantIndex) {
                    0 => 'black mask',
                    1 => 'black stripes and a black mask',
                    2 => 'torn black patches on a pure white base',
                },
            ],
            // M5-R10-30: RKC whole colours the FCI allows (RKC S249 / FCI S246); never merle,
            // never white markings on a coloured dog.
            BreedType::Pomeranian => [
                'color_scheme' => match ($variantIndex) {
                    0 => 'bright orange',
                    1 => 'cream',
                    2 => 'white',
                },
                'eye_color' => 'dark',
                'fur_texture' => 'profuse, fluffy double coat with a frill round the neck',
                'markings' => 'none (whole-coloured)',
            ],
            // M5-R10-31: brindle, seal or black, always with the required white markings (FCI S254 /
            // RKC S257); never solid colours, grey / blue, liver, fawn or merle.
            BreedType::BostonTerrier => [
                'color_scheme' => match ($variantIndex) {
                    0 => 'brindle and white',
                    1 => 'black and white',
                    2 => 'seal and white',
                },
                'eye_color' => 'dark',
                'fur_texture' => 'short, smooth, bright and fine',
                'markings' => 'white muzzle band, white blaze between the eyes and white forechest',
            ],
            // M5-R10-32: black, blue merle, red (liver), red merle, with or without white and tan
            // markings (FCI S265 / AKC S266); never white body splashes.
            BreedType::MiniatureAmericanShepherd => [
                'color_scheme' => match ($variantIndex) {
                    0 => 'blue merle',
                    1 => 'black',
                    2 => 'red merle',
                },
                'eye_color' => match ($variantIndex) {
                    0 => 'blue',
                    1, 2 => 'brown',
                },
                'fur_texture' => 'medium-length, straight to wavy, weather resistant',
                'markings' => 'white collar, chest and legs with copper points',
            ],
            // M5-R10-33: any colour or mixture of colours except merle (KC S274 / FCI S273).
            BreedType::Chihuahua => [
                'color_scheme' => match ($variantIndex) {
                    0 => 'fawn',
                    1 => 'cream',
                    2 => 'black and tan',
                },
                'eye_color' => 'dark',
                'fur_texture' => 'short, soft, close and glossy',
                'markings' => 'none or small white chest marking',
            ],
            // M5-R10-34: KC standard colours (S282) — liver and white, black and white, either with tan markings.
            BreedType::EnglishSpringerSpaniel => [
                'color_scheme' => match ($variantIndex) {
                    0 => 'liver and white',
                    1 => 'black and white',
                    2 => 'liver and white with tan markings',
                },
                'eye_color' => 'dark hazel',
                'fur_texture' => 'close, straight, medium-length with moderate feathering',
                'markings' => 'white blaze, collar, chest and legs',
            ],
            // M5-R10-35: FCI standard colours (S290) — sable, tricolour, blue merle (white collar, frill, legs, tail tip).
            BreedType::ShetlandSheepdog => [
                'color_scheme' => match ($variantIndex) {
                    0 => 'sable and white',
                    1 => 'tricolour (black, tan and white)',
                    2 => 'blue merle and white',
                },
                'eye_color' => 'dark brown',
                'fur_texture' => 'long, harsh, straight double coat with an abundant mane and frill',
                'markings' => 'white collar, frill, chest, legs and tail tip',
            ],
            // M5-R10-36: RKC / FCI standard colours (S299, S297) — orange, liver or black and white, clear or roan.
            BreedType::Brittany => [
                'color_scheme' => match ($variantIndex) {
                    0 => 'orange and white',
                    1 => 'liver and white',
                    2 => 'orange roan',
                },
                'eye_color' => 'brown',
                'fur_texture' => 'dense, fairly fine, flat or slightly wavy medium-length coat',
                'markings' => 'white with orange or liver patches, light ticking on the muzzle and legs',
            ],
            // M5-R10-37: AKC / FCI standard varieties (S307, S304) — ASCOB, black, parti-colour.
            BreedType::AmericanCockerSpaniel => [
                'color_scheme' => match ($variantIndex) {
                    0 => 'buff',
                    1 => 'black',
                    2 => 'red and white parti-colour',
                },
                'eye_color' => 'dark brown',
                'fur_texture' => 'silky, flat or slightly wavy coat with moderate feathering',
                'markings' => 'solid colour, white only on the chest or throat for solid colours',
            ],
            // M5-R10-38: FCI / AKC standard colours (S313, S315) — fawn to mahogany with black overlay and mask.
            BreedType::BelgianMalinois => [
                'color_scheme' => match ($variantIndex) {
                    0 => 'fawn with black overlay',
                    1 => 'rich fawn with black overlay',
                    2 => 'mahogany with black overlay',
                },
                'eye_color' => 'dark brown',
                'fur_texture' => 'short, straight, hard coat with a dense undercoat',
                'markings' => 'pronounced black mask over the muzzle, lips and eyelids, black-tipped hairs',
            ],
            // M5-R10-39: FCI standard colours (S320) — tricolour, lemon and white.
            BreedType::BassetHound => [
                'color_scheme' => match ($variantIndex) {
                    0 => 'black, white and tan tricolour',
                    1 => 'black, white and tan tri-colour',
                    2 => 'lemon and white',
                },
                'eye_color' => 'dark brown',
                'fur_texture' => 'smooth, short, close coat',
                'markings' => 'white chest, legs and tail tip; long low-set ears',
            ],
            // M5-R10-40: FCI S327 / AKC S331 colours — russet gold, golden rust (AKC wording), dark sandy gold; uniform colour.
            BreedType::HungarianVizsla => [
                'color_scheme' => match ($variantIndex) {
                    0 => 'russet gold',
                    1 => 'golden rust',
                    2 => 'dark sandy gold',
                },
                'eye_color' => 'brown, in harmony with the coat',
                'fur_texture' => 'short, dense, smooth coat without undercoat',
                'markings' => 'uniform colour, self-coloured reddish-brown nose, ears a little darker',
            ],
            // M5-R10-41: AKC / FCI standard colours (S343, S336) — solid colours, roans, parti-colours.
            BreedType::EnglishCockerSpaniel => [
                'color_scheme' => match ($variantIndex) {
                    0 => 'golden',
                    1 => 'blue roan',
                    2 => 'black',
                },
                'eye_color' => 'brown',
                'fur_texture' => 'flat, silky coat with moderate feathering',
                'markings' => 'solid colours with at most a small white spot on the chest; roans and parti-colours with white',
            ],
            // M5-R10-42: FCI / AKC (S346, S349) — pure white only ("Colour: Pure white, a pale ivory
            // tinge is permitted."); the variants differ in coat length / texture only.
            BreedType::Maltese => [
                'color_scheme' => 'pure white',
                'eye_color' => 'very dark brown',
                'fur_texture' => match ($variantIndex) {
                    0 => 'long, straight, silky single coat without undercoat',
                    1 => 'long, straight, silky coat with the head hair in a small topknot',
                    2 => 'silky white coat kept at a medium pet length',
                },
                'markings' => 'none',
            ],
            // M5-R10-43: FCI S354 "Silver, apricot, fawn or black." — the variants use the three most
            // typical; fawn / apricot always with the black mask and ears.
            BreedType::Pug => [
                'color_scheme' => match ($variantIndex) {
                    0 => 'fawn with a black mask',
                    1 => 'black',
                    2 => 'apricot with a black mask',
                },
                'eye_color' => 'dark brown',
                'fur_texture' => 'fine, smooth, short and glossy',
                'markings' => 'black mask, black velvet ears, light forehead wrinkles',
            ],
            // M5-R10-44: FCI S364 sable / tricolour / blue merle; RKC S366 "All should carry typical white
            // Collie markings to a greater or lesser degree."
            BreedType::RoughCollie => [
                'color_scheme' => match ($variantIndex) {
                    0 => 'sable and white',
                    1 => 'tricolour (black with tan markings and white)',
                    2 => 'blue merle and white',
                },
                'eye_color' => 'dark brown',
                'fur_texture' => 'very dense, long, straight and harsh outer coat with a soft undercoat, abundant mane and frill',
                'markings' => 'typical white Collie markings: collar, frill, legs and tail tip',
            ],
            // M5-R10-45: FCI S371 "Apricot, fawn or brindle."; AKC S373 dark muzzle, ears and nose.
            BreedType::Mastiff => [
                'color_scheme' => match ($variantIndex) {
                    0 => 'fawn with a dark mask',
                    1 => 'apricot with a dark mask',
                    2 => 'brindle with a dark mask',
                },
                'eye_color' => 'hazel brown',
                'fur_texture' => 'short, dense, close-lying coat, coarser over neck and shoulders',
                'markings' => 'dark mask, dark ears, lightly wrinkled forehead',
            ],
            // M5-R10-46: FCI S377 "Colour: Red, black and tan, sesame, black sesame, red sesame."; urajiro (S377, S380).
            BreedType::ShibaInu => [
                'color_scheme' => match ($variantIndex) {
                    0 => 'red with cream-white urajiro',
                    1 => 'black and tan with cream-white urajiro',
                    2 => 'sesame with cream-white urajiro',
                },
                'eye_color' => 'dark brown',
                'fur_texture' => 'short double coat, harsh straight outer coat over a soft dense undercoat',
                'markings' => 'cream-white urajiro on the muzzle sides, cheeks, throat, chest, belly and inner legs',
            ],
            // M5-R10-47: FCI S385 / RKC S388 "Light wheaten to red wheaten."; the ridge (S388).
            BreedType::RhodesianRidgeback => [
                'color_scheme' => match ($variantIndex) {
                    0 => 'red wheaten',
                    1 => 'light wheaten',
                    2 => 'wheaten with a dark muzzle and ears',
                },
                'eye_color' => 'dark',
                'fur_texture' => 'short, dense, sleek and glossy coat',
                'markings' => 'clearly defined ridge of reversed hair along the spine with two identical crowns',
            ],
            // M5-R10-48: FCI S396 "All colours are admitted on a coat with a white background."; AKC-approved S399
            // "Always parti-color or white with patches of any color(s)." — never all white, never without white.
            BreedType::Papillon => [
                'color_scheme' => match ($variantIndex) {
                    0 => 'white with red patches',
                    1 => 'white with sable patches',
                    2 => 'tricolour: white with black patches and tan markings',
                },
                'eye_color' => 'dark',
                'fur_texture' => 'long, fine, silky, straight single coat with a chest frill',
                'markings' => 'colour covering both ears and over both eyes, white blaze, large erect fringed butterfly ears',
            ],
            // M5-R10-49: RKC standard S403 "Black, white, various shades of brown, black and white, brown and white."
            // — "Any other colour or combination of colours unacceptable."
            BreedType::PortugueseWaterDog => [
                'color_scheme' => match ($variantIndex) {
                    0 => 'solid black',
                    1 => 'black with white on the chin and chest',
                    2 => 'brown',
                },
                'eye_color' => 'dark brown',
                'fur_texture' => 'profuse curly single coat without undercoat',
                'markings' => 'traditional lion clip: muzzle and hindquarters clipped, plume at the tail tip, heart-shaped drop ears',
            ],
            // M5-R10-50: FCI S410 "Pure white." / RKC S412 "White, but cream or apricot markings acceptable up to 18 months."
            // — an adult is always pure white.
            BreedType::BichonFrise => [
                'color_scheme' => 'pure white',
                'eye_color' => 'very dark',
                'fur_texture' => match ($variantIndex) {
                    0 => 'loose, soft corkscrew curls in a natural rounded trim',
                    1 => 'loose, soft corkscrew curls, slightly fuller on the head',
                    2 => 'loose, soft corkscrew curls, neatly scissored',
                },
                'markings' => 'black eye rims with dark haloes, plumed tail over the back',
            ],
            // M5-R10-51: FCI S420 "Color: Negro, blanco y negro y castaño."; AKC S421 gray — never (not FCI).
            BreedType::Newfoundland => [
                'color_scheme' => match ($variantIndex) {
                    0 => 'solid black',
                    1 => 'white and black (Landseer)',
                    2 => 'solid brown',
                },
                'eye_color' => 'dark brown',
                'fur_texture' => 'flat, water-resistant, moderately long double coat with a dense undercoat',
                'markings' => 'closely fitting eyelids, broad deep muzzle',
            ],
            // M5-R10-52: FCI S428 "Black spotted variety with black spots, liver spotted variety with brown spots."
            BreedType::Dalmatian => [
                'color_scheme' => match ($variantIndex) {
                    0, 2 => 'pure white with round black spots',
                    1 => 'pure white with round liver (brown) spots',
                },
                'eye_color' => 'dark brown',
                'fur_texture' => 'short, shiny, hard and dense coat',
                'markings' => 'clearly defined round spots, spotted ears and tail, no patches',
            ],
            // M5-R10-53: KC standard S436 "Blue, blue-mottled or blue speckled with or without other markings." / red speckle.
            BreedType::AustralianCattleDog => [
                'color_scheme' => match ($variantIndex) {
                    0, 2 => 'blue speckled with black and tan head markings',
                    1 => 'even red speckle with darker red head markings',
                },
                'eye_color' => 'dark brown',
                'fur_texture' => 'smooth, short, hard and weather-resistant double coat',
                'markings' => 'evenly distributed head markings, full low-set tail with a good brush',
            ],
            // M5-R10-54: KC standard S443 "Any colour or mixture of colours, except merle." (never merle).
            BreedType::Whippet => [
                'color_scheme' => match ($variantIndex) {
                    0 => 'fawn',
                    1 => 'brindle',
                    2 => 'fawn and white parti-colour',
                },
                'eye_color' => 'dark',
                'fur_texture' => 'fine, short and close coat',
                'markings' => 'no merle, long tapering tail without feathering',
            ],
            // M5-R10-55: FCI standard S449 colours (never black — AKC S451 / UKC S452).
            BreedType::WirehairedPointingGriffon => [
                'color_scheme' => match ($variantIndex) {
                    0 => 'steel grey with brown (liver) patches',
                    1 => 'liver roan',
                    2 => 'white and orange',
                },
                'eye_color' => 'dark yellow or brown',
                'fur_texture' => 'harsh, wiry medium-length coat with a soft undercoat',
                'markings' => 'moustache and bushy eyebrows, brown nose, natural tail carried horizontally',
            ],
            // M5-R10-56: FCI standard No. 263 S458 colours (never black, no white except a small chest spot).
            BreedType::ChesapeakeBayRetriever => [
                'color_scheme' => match ($variantIndex) {
                    0 => 'solid brown',
                    1 => 'solid sedge (reddish gold)',
                    2 => 'solid deadgrass (straw to dull tan)',
                },
                'eye_color' => 'clear yellowish or amber',
                'fur_texture' => 'thick, short, slightly wavy coat with a dense woolly undercoat',
                'markings' => 'no white except at most a small spot on the chest or toes, natural tail of medium length',
            ],
            // M5-R10-57: FCI standard No. 212 S464 colours (pure white, cream, white and biscuit; never beige, never blue eyes).
            BreedType::Samoyed => [
                'color_scheme' => match ($variantIndex) {
                    0 => 'pure white',
                    1 => 'cream',
                    2 => 'white and biscuit',
                },
                'eye_color' => 'dark brown',
                'fur_texture' => 'abundant, thick, dense double coat with a silver sheen',
                'markings' => 'black lips upturned in the "Samoyed smile", black eye rims, plumed tail curved over the back',
            ],
            // M5-R10-58: Kennel Club standard S473 colours (black, brindle, wheaten; no other colour, no white patches).
            BreedType::ScottishTerrier => [
                'color_scheme' => match ($variantIndex) {
                    0 => 'black',
                    1 => 'brindle',
                    2 => 'wheaten',
                },
                'eye_color' => 'dark brown',
                'fur_texture' => 'harsh, dense, wiry close-lying double coat',
                'markings' => 'trimmed beard, eyebrows and leg furnishings, small pointed erect ears, tail carried upright',
            ],
            // M5-R10-59: FCI standard No. 99 S478 colours (silver, roe or mouse grey; grey only, small white marks on
            // the chest and toes at most).
            BreedType::Weimaraner => [
                'color_scheme' => match ($variantIndex) {
                    0 => 'silver grey',
                    1 => 'roe grey',
                    2 => 'mouse grey',
                },
                'eye_color' => 'amber',
                'fur_texture' => 'short, strong, very dense, smooth-lying coat',
                'markings' => 'grey only, at most small white marks on the chest and toes, natural undocked tail',
            ],
            // M5-R10-60: Kennel Club standard S485 colours (black, blue, cream, fawn, red, white, or any of these broken
            // with white; never merle, brindle or tan markings).
            BreedType::ItalianGreyhound => [
                'color_scheme' => match ($variantIndex) {
                    0 => 'fawn',
                    1 => 'blue grey',
                    2 => 'black',
                },
                'eye_color' => 'dark',
                'fur_texture' => 'short, fine, glossy coat',
                'markings' => 'solid colour, at most white on the chest and feet, small rose-shaped ears, long fine low-carried tail',
            ],
            // M5-R10-61: Royal Kennel Club standard S494 colours (pure black, pepper and salt, black and silver; any other
            // colour unacceptable).
            BreedType::GiantSchnauzer => [
                'color_scheme' => match ($variantIndex) {
                    0 => 'solid black',
                    1 => 'pepper and salt with a dark facial mask',
                    2 => 'black and silver',
                },
                'eye_color' => 'dark',
                'fur_texture' => 'harsh, wiry, dense coat with bushy eyebrows and a beard',
                'markings' => 'no white patches, natural uncropped V-shaped ears, natural undocked tail',
            ],
            // M5-R10-62: FCI standard S501 colours (black and tan, liver and tan, red; no excessive white).
            BreedType::Bloodhound => [
                'color_scheme' => match ($variantIndex) {
                    0 => 'black and tan',
                    1 => 'liver and tan',
                    2 => 'red',
                },
                'eye_color' => 'dark brown',
                'fur_texture' => 'short, dense, weatherproof coat with moderate loose skin',
                'markings' => 'no excessive white, long low-set velvety ears, healthy eyelids',
            ],
            // M5-R10-63: FCI standard S507 colours (any colour incl. pinto, brindle and white; never merle or liver).
            BreedType::Akita => [
                'color_scheme' => match ($variantIndex) {
                    0 => 'red fawn with a black mask',
                    1 => 'pinto (white with large, evenly placed patches)',
                    2 => 'brindle with a black mask',
                },
                'eye_color' => 'dark brown',
                'fur_texture' => 'thick double coat with a harsh, straight outer coat',
                'markings' => 'never merle or liver, small strongly erect ears, large tail curled over the back',
            ],
            // M5-R10-64: FCI 38 (S514) colours — red, brindle, sable, blue merle, tricolour; white only as
            // markings (never predominating); long fox-brush tail, never docked.
            BreedType::CardiganWelshCorgi => [
                'color_scheme' => match ($variantIndex) {
                    0 => 'red',
                    1 => 'brindle',
                    2 => 'sable',
                },
                'eye_color' => 'dark',
                'fur_texture' => 'short to medium, hard-textured and weatherproof, with a good undercoat',
                'markings' => 'white markings on the neck, chest and legs, never predominantly white, long fox-brush tail',
            ],
            // M5-R10-65: colours every standard read accepts (RKC S522, FCI S520, AKC S523) — liver roan, liver and white,
            // solid liver; never black, solid black or tricolour; natural undocked tail.
            BreedType::GermanWirehairedPointer => [
                'color_scheme' => match ($variantIndex) {
                    0 => 'liver roan',
                    1 => 'liver and white',
                    2 => 'solid liver',
                },
                'eye_color' => 'hazel to dark brown',
                'fur_texture' => 'harsh, wiry, flat-lying outer coat with a dense undercoat, short beard and eyebrows',
                'markings' => 'liver head, never black, natural undocked tail reaching to the hocks',
            ],
            // M5-R10-66: colours of the RKC (S530) and FCI (S528) standards — red mantle, white with red patches, red-brindle
            // and white; never solid white, solid red, black, merle or tricolour; tight eyelids (Breed Watch S531).
            BreedType::SaintBernard => [
                'color_scheme' => match ($variantIndex) {
                    0 => 'red and white with a dark mask',
                    1 => 'white with red patches',
                    2 => 'red-brindle and white',
                },
                'eye_color' => 'dark brown, with tight healthy eyelids',
                'fur_texture' => 'short, dense, smooth and close-lying double coat',
                'markings' => 'white muzzle, blaze, collar, chest, feet and tail tip, never solid white or solid red',
            ],
            // M5-R10-67: colours of the FCI (S537) and RKC (S539) standards — brindle, red, fawn, black, blue, white or any
            // of these with white; never black and tan or liver (unacceptable); natural rose ears and tail.
            BreedType::StaffordshireBullTerrier => [
                'color_scheme' => match ($variantIndex) {
                    0 => 'brindle',
                    1 => 'brindle and white',
                    2 => 'red',
                },
                'eye_color' => 'dark',
                'fur_texture' => 'smooth, short and close',
                'markings' => 'never black and tan or liver, small rose ears, short but clearly visible muzzle, natural tapering tail',
            ],
            // M5-R10-68: colours of the FCI (S546) and RKC (S548) standards — black or grizzle saddle, all other parts tan;
            // any other colour unacceptable; natural V-shaped ears and an undocked tail.
            BreedType::AiredaleTerrier => [
                'color_scheme' => match ($variantIndex) {
                    0 => 'tan with a black saddle',
                    1 => 'tan with a grizzle saddle',
                    2 => 'rich tan with a dark black saddle',
                },
                'eye_color' => 'dark',
                'fur_texture' => 'hard, dense and wiry, lying straight and close',
                'markings' => 'black or grizzle saddle on the back, top of the neck and top of the tail, all other parts tan, never solid black, natural undocked tail',
            ],
            // M5-R10-70: colours of the FCI standard (S558) — white must predominate with black and/or tan markings;
            // button or dropped ears and a natural undocked tail.
            BreedType::RussellTerrier => [
                'color_scheme' => match ($variantIndex) {
                    0 => 'white with tan markings',
                    1 => 'white with black and tan markings',
                    2 => 'white with black markings',
                },
                'eye_color' => 'dark',
                'fur_texture' => 'smooth, short and weatherproof',
                'markings' => 'predominantly white body, markings mostly on the head, ears and around the tail, never mostly black or tan, button or dropped ears, natural undocked tail',
            ],
            // M5-R10-71: colours of the FCI standard (S566) — any shade of fawn, red or brindle with an essential black muzzle;
            // moderate muzzle with open nostrils (PDSA S568), natural ears and tail.
            BreedType::Bullmastiff => [
                'color_scheme' => match ($variantIndex) {
                    0 => 'fawn with a black mask',
                    1 => 'red with a black mask',
                    2 => 'brindle with a black mask',
                },
                'eye_color' => 'dark or hazel',
                'fur_texture' => 'short, hard and lying flat',
                'markings' => 'black muzzle mask toning off towards the eyes, at most a slight white mark on the chest, no other white, moderate muzzle with open nostrils, natural tail',
            ],
            // M5-R10-72: any colour except merle (FCI S571) — three common Hairless skin colourings; healthy bare skin with a
            // silky crest, socks and tail plume (never a Powder Puff).
            BreedType::ChineseCrested => [
                'color_scheme' => match ($variantIndex) {
                    0 => 'pink skin with dark grey spots, white crest, socks and plume',
                    1 => 'solid dark slate-grey skin, white crest, socks and plume',
                    2 => 'solid pink skin, cream crest, socks and plume',
                },
                'eye_color' => 'very dark, almost black',
                'fur_texture' => 'hairless smooth skin with soft, silky long hair only on the head, feet and tail',
                'markings' => 'bare body skin, long silky crest on the head, hairy socks, flowing tail plume, large erect ears, never merle',
            ],
            // M5-R10-73: various shades of red or orange (FCI S577), white markings only on the tail tip, feet, chest and
            // blaze (never on the body), never black, grey or silver.
            BreedType::NovaScotiaDuckTollingRetriever => [
                'color_scheme' => match ($variantIndex) {
                    0 => 'red with a white blaze, chest, feet and tail tip',
                    1 => 'orange with a white blaze, chest, feet and tail tip',
                    2 => 'solid red with lighter feathering',
                },
                'eye_color' => 'amber to brown',
                'fur_texture' => 'water-repellent double coat of medium length, soft with a dense undercoat, feathered tail',
                'markings' => 'lighter feathering and underside of the tail, white only on the tail tip, feet, chest and blaze, never black, grey or silver',
            ],
            // M5-R10-75: cream, wheaten, red, grey or nearly black, brindling acceptable (KC standard S584); never solid black,
            // white, or black and tan.
            BreedType::CairnTerrier => [
                'color_scheme' => match ($variantIndex) {
                    0 => 'wheaten with darker ears and muzzle',
                    1 => 'red with darker ears and muzzle',
                    2 => 'grey brindle with darker ears and muzzle',
                },
                'eye_color' => 'dark hazel',
                'fur_texture' => 'profuse, harsh, weather-resistant double coat with a short soft undercoat, natural and shaggy',
                'markings' => 'darker points on the ears and muzzle, shaggy eyebrows, never solid black, white, or black and tan',
            ],
            // M5-R10-76: white, or coloured — brindle (preferred), black brindle, red, fawn, tricolour (FCI S590); never blue,
            // liver or merle.
            BreedType::BullTerrier => [
                'color_scheme' => match ($variantIndex) {
                    0 => 'pure white',
                    1 => 'brindle with white markings',
                    2 => 'red with white markings',
                },
                'eye_color' => 'dark, almost black',
                'fur_texture' => 'short, flat, harsh coat with a fine gloss and tight skin',
                'markings' => 'egg-shaped head, small narrow triangular eyes, never blue, liver or merle',
            ],
            // M5-R10-77: self-coloured red (deer red to dark red brown) or black and tan (FCI S594); never chocolate, blue,
            // fawn, merle or white; natural ears and tail.
            BreedType::MiniaturePinscher => [
                'color_scheme' => match ($variantIndex) {
                    0 => 'self-coloured deer red',
                    1 => 'lacquer black with red-brown markings (black and tan)',
                    2 => 'dark red-brown',
                },
                'eye_color' => 'dark',
                'fur_texture' => 'short, dense, smooth, close and shiny coat',
                'markings' => 'natural uncropped ears and natural tail, never chocolate, blue, fawn, merle or white',
            ],
            // M5-R10-78: white, or white with badger / wolf-grey / pale yellow / orange patches on the head and ears (FCI S599);
            // never black, brindle or merle.
            BreedType::PyreneanMountainDog => [
                'color_scheme' => match ($variantIndex) {
                    0 => 'pure white',
                    1 => 'white with badger (grey-brown) patches on the head and ears',
                    2 => 'white with pale yellow patches on the head and ears',
                },
                'eye_color' => 'amber-brown',
                'fur_texture' => 'thick, flat, fairly long outer coat over a dense woolly undercoat, with a ruff at the neck',
                'markings' => 'black nose and eye rims, double dewclaws on the hind legs, never black, brindle or merle',
            ],
            // M5-R10-79: one standard colour, clear wheaten in shades from light wheaten to golden (S611 / S609); never white,
            // red, black or black and tan.
            BreedType::SoftCoatedWheatenTerrier => [
                'color_scheme' => match ($variantIndex) {
                    0 => 'clear wheaten',
                    1 => 'light clear wheaten',
                    2 => 'golden clear wheaten',
                },
                'eye_color' => 'dark hazel',
                'fur_texture' => 'soft, silky single coat falling in loose waves or large loose curls',
                'markings' => 'black nose and eye rims, slightly darker ears allowed, natural undocked tail, never white, red, black or black and tan',
            ],
            // M5-R10-80: standard colours grey, brindle, wheaten (S616 / S618); never merle, parti-colour or liver.
            BreedType::IrishWolfhound => [
                'color_scheme' => match ($variantIndex) {
                    0 => 'grey',
                    1 => 'grey brindle',
                    2 => 'wheaten',
                },
                'eye_color' => 'dark',
                'fur_texture' => 'rough, hard, wiry coat with longer hair over the eyes and a beard',
                'markings' => 'black nose, small rose ears, long natural tail carried low, white allowed only on the chest, toes and tail tip, never merle or parti-colour',
            ],
            // M5-R10-81: standard-permitted colours brindle, blue, black (S626 / S628); never black and tan, liver, merle or mostly white.
            BreedType::AmericanStaffordshireTerrier => [
                'color_scheme' => match ($variantIndex) {
                    0 => 'brindle',
                    1 => 'blue',
                    2 => 'black',
                },
                'eye_color' => 'dark',
                'fur_texture' => 'short, close, stiff, glossy coat',
                'markings' => 'black nose, natural uncropped rose or half-prick ears, natural undocked tail, never black and tan, liver, merle or mostly white',
            ],
            // M5-R10-82: standard colours (S631 / S633); never black, grey or black pigment.
            BreedType::LagottoRomagnolo => [
                'color_scheme' => match ($variantIndex) {
                    0 => 'brown roan (white finely flecked with brown)',
                    1 => 'solid off-white',
                    2 => 'white with brown patches',
                },
                'eye_color' => 'ochre to hazel',
                'fur_texture' => 'dense woolly coat of tight ring-shaped curls, evenly clipped',
                'markings' => 'brown nose, curly facial furnishings, never black coat, black patches or black pigment',
            ],
            // M5-R10-83: standard colours (S638), white underbody and face markings; never blue eyes.
            BreedType::AlaskanMalamute => [
                'color_scheme' => match ($variantIndex) {
                    0 => 'grey and white with a grey cap and white face markings',
                    1 => 'black and white with a dark cap and white face markings',
                    2 => 'sable and white with white face markings',
                },
                'eye_color' => 'brown',
                'fur_texture' => 'thick, coarse guard coat over a dense woolly undercoat',
                'markings' => 'white underbody, legs and face markings, black nose, plume tail over the back, never blue eyes',
            ],
            // M5-R10-84: standard colours (S643 / S645), white feet, chest and tail tip.
            BreedType::Basenji => [
                'color_scheme' => match ($variantIndex) {
                    0 => 'chestnut red and white with white feet, chest and tail tip',
                    1 => 'black and white with white feet, chest and tail tip',
                    2 => 'black, tan and white tricolour with tan markings on the muzzle and cheeks',
                },
                'eye_color' => 'dark brown',
                'fur_texture' => 'short, sleek, close and very fine coat',
                'markings' => 'white feet, chest and tail tip, fine forehead wrinkles, tail curled tightly over the back',
            ],
            // M5-R10-85: standard pied colours (S650), always patches of colour with white; never brindle or merle.
            BreedType::RatTerrier => [
                'color_scheme' => match ($variantIndex) {
                    0 => 'black, tan and white tricolour pied with tan points',
                    1 => 'red and white pied',
                    2 => 'chocolate, tan and white pied with a brown nose',
                },
                'eye_color' => 'dark brown',
                'fur_texture' => 'short, close-lying, smooth and shiny coat',
                'markings' => 'large patches of colour on a white body, upright ears, natural long tail, never brindle or merle',
            ],
            // M5-R10-86: the only standard colour (S653), the same tricolour in every variant.
            BreedType::GreaterSwissMountainDog => [
                'color_scheme' => match ($variantIndex) {
                    0, 1, 2 => 'black, tan and white tricolour',
                },
                'eye_color' => 'hazel to chestnut brown',
                'fur_texture' => 'short-to-medium, dense, glossy double coat',
                'markings' => 'symmetrical tan above the eyes, on the cheeks, chest and legs; white blaze, muzzle, chest, feet and tail tip',
            ],
            // M5-R10-87: solid colours only (S663); never white, brindle, patches or black and tan.
            BreedType::SharPei => [
                'color_scheme' => match ($variantIndex) {
                    0 => 'solid fawn',
                    1 => 'solid red',
                    2 => 'solid black',
                },
                'eye_color' => 'dark brown',
                'fur_texture' => 'very short, harsh, bristly coat',
                'markings' => 'one solid colour, moderate wrinkles on the forehead and withers only, eyes clearly open, never white, brindle or patches',
            ],
            // M5-R10-88: KC standard colours only (S671); never white markings, merle or brindle.
            BreedType::BrusselsGriffon => [
                'color_scheme' => match ($variantIndex) {
                    0, 1 => 'clear red',
                    2 => 'black and rich tan',
                },
                'eye_color' => 'very dark brown',
                'fur_texture' => 'harsh, wiry rough coat with a beard',
                'markings' => 'no white markings, moderate short face with open nostrils, never merle or brindle',
            ],
            // M5-R10-89: one standard colour (FCI S675); never red and white, never black.
            BreedType::IrishSetter => [
                'color_scheme' => 'rich chestnut red',
                'eye_color' => 'dark hazel',
                'fur_texture' => 'flat, silky coat of moderate length with long feathering',
                'markings' => 'no black, at most a small white mark on the chest or toes, never red and white',
            ],
            // M5-R10-90: one colour from fawn to wolf sable with a black mask (FCI S682); never without the mask.
            BreedType::AnatolianShepherdDog => [
                'color_scheme' => 'fawn with a black mask',
                'eye_color' => 'dark brown',
                'fur_texture' => 'short to medium dense double coat, slightly longer on the neck',
                'markings' => 'black mask on the muzzle, dark ears, at most a small white patch on the chest',
            ],
            // M5-R10-91: all colours are standard (KC S692 / FCI S690) — never albino, liver or merle.
            BreedType::Pekingese => [
                'color_scheme' => match ($variantIndex) {
                    0, 1 => 'red-gold with a black mask',
                    2 => 'fawn with a black mask',
                },
                'eye_color' => 'dark brown',
                'fur_texture' => 'moderately long, straight coat with a mane and feathering',
                'markings' => 'black nose, lips and eye rims, moderate short face with an evident muzzle and open nostrils, never albino, liver or merle',
            ],
            // M5-R10-92: whole colours only (FCI S696) — never patches, parti-colour or merle.
            BreedType::ChowChow => [
                'color_scheme' => match ($variantIndex) {
                    0, 1 => 'solid red, light golden to deep red',
                    2 => 'solid black',
                },
                'eye_color' => 'dark brown',
                'fur_texture' => 'profuse, dense, straight stand-off rough coat with a full mane',
                'markings' => 'whole-coloured, black nose, moderate broad muzzle, clean open eyes, never patches, parti-colour or merle',
            ],
            // M5-R10-93: grey, grizzle or blue with white (FCI S703) — never brown or merle.
            BreedType::OldEnglishSheepdog => [
                'color_scheme' => match ($variantIndex) {
                    0, 1 => 'grey body with a white head, neck, forequarters and underbelly',
                    2 => 'blue-grey body with a white head, neck, forequarters and underbelly',
                },
                'eye_color' => 'dark brown',
                'fur_texture' => 'profuse, harsh, shaggy coat, not straight and free from curl',
                'markings' => 'white head and forequarters, black nose, natural feathered tail, never brown or merle',
            ],
            // M5-R10-94: grey-shaded only (FCI S246) — never white markings.
            BreedType::Keeshond => [
                'color_scheme' => 'grey-shaded silver-grey with black hair tips, lighter mane, black tail tip',
                'eye_color' => 'dark brown',
                'fur_texture' => 'long, straight, stand-off double coat with a thick mane',
                'markings' => 'dark muzzle and ears, pencilled spectacles around the eyes, black nose, never white markings',
            ],
            // M5-R10-95: FCI-Standard N° 182 (S712) colours (pepper and salt, pure black; never black and silver, white, brown
            // or patches).
            BreedType::StandardSchnauzer => [
                'color_scheme' => match ($variantIndex) {
                    0, 1 => 'pepper and salt with a dark facial mask',
                    2 => 'solid black',
                },
                'eye_color' => 'dark',
                'fur_texture' => 'harsh, wiry, dense coat with bushy eyebrows and a beard',
                'markings' => 'no white patches, natural uncropped V-shaped ears, natural undocked tail',
            ],
            // M5-R10-96: FCI-Standard N° 283 (S722) colour — white only (never black markings, tan, tricolour or patches).
            BreedType::CotonDeTulear => [
                'color_scheme' => 'pure white',
                'eye_color' => 'dark',
                'fur_texture' => 'long, very soft, cotton-textured coat, slightly wavy',
                'markings' => 'black nose and black eye rims, no coloured patches',
            ],
            // M5-R10-97: standard belton colours only (FCI S730); never solid coloured.
            BreedType::EnglishSetter => [
                'color_scheme' => 'blue belton (white evenly flecked with black)',
                'eye_color' => 'dark brown',
                'fur_texture' => 'slightly wavy, long silky coat with feathering',
                'markings' => 'flecked (belton) all over rather than heavy patches, never solid coloured',
            ],
            // M5-R10-98: standard colours only (FCI S738, all equally acceptable); never merle.
            BreedType::LhasaApso => [
                'color_scheme' => 'golden',
                'eye_color' => 'dark',
                'fur_texture' => 'long, heavy, straight, hard coat with a moderate undercoat',
                'markings' => 'heavy head furnishings with whiskers and beard, black nose, never merle',
            ],
            // M5-R10-100: standard colours only (FCI S755, self-coloured fawn); never brindle, never white on head or body.
            BreedType::DogueDeBordeaux => [
                'color_scheme' => 'mahogany fawn',
                'eye_color' => 'hazel to dark brown',
                'fur_texture' => 'fine, short, soft coat',
                'markings' => 'brown mask, only a little white on the chest or toes, never brindle',
            ],
            // M5-R10-101: standard colours only (FCI S761 "Black or liver only."); never yellow.
            BreedType::FlatCoatedRetriever => [
                'color_scheme' => 'solid black',
                'eye_color' => 'dark brown',
                'fur_texture' => 'dense, flat, glossy coat of fine to medium texture with feathered legs and tail',
                'markings' => 'solid colour, never yellow or cream',
            ],
            // M5-R10-102: standard colours only (FCI S768 "Red, wheaten, grizzle and tan, or blue and tan."); never black, never white feet.
            BreedType::BorderTerrier => [
                'color_scheme' => 'grizzle and tan',
                'eye_color' => 'dark',
                'fur_texture' => 'harsh, dense, wiry close-lying coat with a close undercoat',
                'markings' => 'dark muzzle, at most a little white on the chest, never white feet',
            ],
            // M5-R10-103: standard colours only (FCI S783 lion yellow, red, reddish brown, sandy — always with a black mask); never black as the basic colour.
            BreedType::Leonberger => [
                'color_scheme' => 'lion yellow with a black mask',
                'eye_color' => 'brown',
                'fur_texture' => 'medium soft to coarse, long, close-fitting double coat with a mane and feathering',
                'markings' => 'black mask, black hair tips allowed, at most a small white patch on the chest',
            ],
            // M5-R10-104: standard colours only (FCI S790 / RKC S788 / AKC S792: black and tan, harlequin); never white, solid black or fawn.
            BreedType::Beauceron => [
                'color_scheme' => 'black and tan',
                'eye_color' => 'dark brown',
                'fur_texture' => 'short, rough, thick, coarse coat lying close to the body with a dense undercoat',
                'markings' => 'squirrel-red tan spots over the eyes, on the muzzle, chest and lower legs, at most a faint white spot on the chest',
            ],
            // M5-R10-105: standard colours only (FCI S797: grey, brindle, overlaid with black, uniform black); never fawn, white, chocolate or pepper and salt.
            BreedType::BouvierDesFlandres => [
                'color_scheme' => 'dark grey brindle',
                'eye_color' => 'dark brown',
                'fur_texture' => 'coarse, dry, matt, slightly tousled coat about 6 cm long with a dense undercoat, moustache, full beard and eyebrows',
                'markings' => 'no markings, at most a small white star on the chest',
            ],
            // M5-R10-106: standard colours only (FCI S802: white to black in any combination); never brown, blue, lilac or a non-black nose.
            BreedType::Borzoi => [
                'color_scheme' => 'white with red patches',
                'eye_color' => 'dark brown',
                'fur_texture' => 'long, silky, light, wavy coat with feathering on the neck, chest, legs and tail',
                'markings' => 'large red patches on a white coat, black nose and black eye rims',
            ],
            // M5-R10-107: standard colours only (RKC S806: black and white or red and white) — never tricolour or solid white.
            BreedType::JapaneseChin => [
                'color_scheme' => 'black and white',
                'eye_color' => 'dark brown',
                'fur_texture' => 'profuse, long, straight, silky coat with feathering on the ears, neck, thighs and tail',
                'markings' => 'white coat with symmetrical black markings around the eyes and over the ears, a white blaze, moderate short face with a visible muzzle and open nostrils',
            ],
            // M5-R10-108: standard colours only (FCI S812: red, wheaten, black and tan or grizzle) — no white patches.
            BreedType::NorwichTerrier => [
                'color_scheme' => 'red',
                'eye_color' => 'dark brown',
                'fur_texture' => 'hard, wiry, straight close-lying coat with a ruff around the face',
                'markings' => 'solid red coat without white patches, black nose, erect pointed ears',
            ],
            // M5-R10-109: standard colours only (FCI S819) — pure white as the anchor; never blue, liver or merle.
            BreedType::MiniatureBullTerrier => [
                'color_scheme' => 'pure white',
                'eye_color' => 'dark, almost black',
                'fur_texture' => 'short, flat, harsh coat with a fine gloss',
                'markings' => 'pure white coat, black nose, downfaced egg-shaped head, small erect ears',
            ],
            // M5-R10-110: the only standard colour (FCI S825 "Totally black."), no white spots.
            BreedType::Schipperke => [
                'color_scheme' => 'black',
                'eye_color' => 'dark brown',
                'fur_texture' => 'abundant, thick, straight, harsh coat with a ruff, mane and culottes',
                'markings' => 'solid black coat without white spots, black nose, erect very small pointed ears',
            ],
            // M5-R10-111: the two Tervueren colours of FCI standard 15 (S831) — fawn (preferred) and grey, both with black overlay and mask.
            BreedType::BelgianTervuren => [
                'color_scheme' => match ($variantIndex) {
                    0 => 'fawn with black overlay',
                    1 => 'rich fawn with black overlay',
                    2 => 'grey with black overlay',
                },
                'eye_color' => 'dark brown',
                'fur_texture' => 'long, smooth coat with a dense undercoat, a ruff, breeches and a plumed tail',
                'markings' => 'pronounced black mask over the muzzle, lips and eyelids, black-tipped hairs, erect triangular ears',
            ],
            // M5-R10-112: AKC colours (S835) — tricolour (the portrait default), white and tan, white and black; always a mostly white body.
            BreedType::ToyFoxTerrier => [
                'color_scheme' => match ($variantIndex) {
                    0 => 'tricolour: white body, black head with tan markings',
                    1 => 'white body with a tan head',
                    2 => 'white body with a black head',
                },
                'eye_color' => 'dark brown',
                'fur_texture' => 'short, satiny, shiny, smooth coat',
                'markings' => 'predominantly white body, erect pointed V-shaped ears, natural tail held erect',
            ],
            // M5-R10-113: the one standard colour (FCI S841 "No other colour permissible.").
            BreedType::GordonSetter => [
                'color_scheme' => 'black and tan (coal black with chestnut-red tan markings)',
                'eye_color' => 'dark brown',
                'fur_texture' => 'flat coat of moderate length with long silky feathering',
                'markings' => 'tan above the eyes, on the muzzle, throat, chest, legs and under the tail, never another colour',
            ],
            // M5-R10-114: FCI S849 "All colours, except merle which is unacceptable." (gold with a black mask = default).
            BreedType::AfghanHound => [
                'color_scheme' => 'golden with a black mask',
                'eye_color' => 'dark',
                'fur_texture' => 'long, very fine, silky coat with a short saddle along the back',
                'markings' => 'black mask on the muzzle, long silky ear hair, natural tail with a ring at the end, never merle',
            ],
            // M5-R10-115: FCI S855 "All shades of blue and tan are acceptable" — "Silver and white not acceptable."
            BreedType::AustralianSilkyTerrier => [
                'color_scheme' => 'silver blue and tan',
                'eye_color' => 'dark',
                'fur_texture' => 'straight, flat, fine, glossy silky coat parted along the back, following the body outline',
                'markings' => 'tan legs and face, silver or fawn topknot, pricked ears free from long hair, natural erect tail',
            ],
            // M5-R10-116: FCI S864 "White or predominantly white with tan, lemon or black markings, or any combination of these colours."
            BreedType::ParsonRussellTerrier => [
                'color_scheme' => 'predominantly white with tan markings',
                'eye_color' => 'dark',
                'fur_texture' => 'harsh, dense, close smooth or broken coat with a good undercoat',
                'markings' => 'tan markings on the head and at the root of the tail, small V-shaped drop ears, natural undocked tail',
            ],
            // M5-R10-117: FCI S871 "White predominates with black, black and tan or tan markings."
            BreedType::WireFoxTerrier => [
                'color_scheme' => 'white with black and tan markings',
                'eye_color' => 'dark',
                'fur_texture' => 'dense, very wiry broken coat with a short, softer undercoat',
                'markings' => 'black saddle and tan head markings on a white body, small V-shaped ears folded forward, natural tail carried erect',
            ],
            // M5-R10-119: FCI S888 jet black and rich mahogany tan — the only standard colour.
            BreedType::ManchesterTerrier => [
                'color_scheme' => 'jet black and rich mahogany tan',
                'eye_color' => 'dark',
                'fur_texture' => 'close, smooth, short and glossy coat of firm texture',
                'markings' => 'tan muzzle, cheek and eyebrow spots, tan legs with black toes and thumbmarks, small natural V-shaped ears, short tapering tail',
            ],
            // M5-R10-121: FCI S904 golden (the portrait default of the named standard colours).
            BreedType::TibetanTerrier => [
                'color_scheme' => 'golden',
                'eye_color' => 'dark brown',
                'fur_texture' => 'profuse, fine, long double coat, straight or slightly waved',
                'markings' => 'long hair falling over the eyes, pendant V-shaped feathered ears, tail curled over the back',
            ],
            // M5-R10-122: FCI S912 / S913 brindle (the portrait default of the named standard colours).
            BreedType::Greyhound => [
                'color_scheme' => 'brindle',
                'eye_color' => 'dark',
                'fur_texture' => 'fine, close, short coat',
                'markings' => 'brindle striping over the body, small rose-shaped ears folded back, long low-carried tail',
            ],
            // M5-R10-123: FCI S924 solid black skin (the portrait default of the named standard colours), hairless variety.
            BreedType::Xoloitzcuintli => [
                'color_scheme' => 'solid black skin',
                'eye_color' => 'dark',
                'fur_texture' => 'hairless, smooth skin',
                'markings' => 'short coarse hair only on the top of the head, long large erect ears, long thin tapering tail',
            ],
            // M5-R10-124: FCI S935 white with orange markings (the portrait default of the standard colours).
            BreedType::SpinoneItaliano => [
                'color_scheme' => 'white with orange markings',
                'eye_color' => 'ochre',
                'fur_texture' => 'rough, dense, harsh coat of medium length',
                'markings' => 'orange patches on a white coat, thick eyebrows, moustache and beard, low-carried triangular ears, natural thick tail',
            ],

            // M5-R10-125: FCI S943 liver and white (the portrait default of the four usual colours).
            BreedType::Pointer => [
                'color_scheme' => 'liver and white',
                'eye_color' => 'hazel',
                'fur_texture' => 'fine, short, hard, smooth coat with a decided sheen',
                'markings' => 'liver patches on a white coat, slightly dish-faced muzzle, thin ears lying close to the head, natural medium-length tail',
            ],

            // M5-R10-126: FCI S949 black (the portrait default of the seven standard colours).
            BreedType::Mudi => [
                'color_scheme' => 'black',
                'eye_color' => 'dark brown',
                'fur_texture' => 'dense, shiny, wavy or slightly curled coat of medium length, short and smooth on the head',
                'markings' => 'solid black, wedge-shaped head, high-set prick ears covered with abundant hair, natural tail',
            ],

            // M5-R10-127: FCI S955 black and tan (the portrait default of the two standard colours).
            BreedType::WelshTerrier => [
                'color_scheme' => 'black and tan',
                'eye_color' => 'dark brown',
                'fur_texture' => 'wiry, hard, very close and abundant coat',
                'markings' => 'black jacket with rich tan head, legs and underparts, small V-shaped ears carried forward, natural tail carried erect',
            ],

            // M5-R10-128: FCI S960 grey (the only standard colour).
            BreedType::NorwegianElkhound => [
                'color_scheme' => 'grey',
                'eye_color' => 'dark brown',
                'fur_texture' => 'thick, coarse, abundant medium-length coat with a soft undercoat',
                'markings' => 'black-tipped grey outer coat, lighter silver-grey chest, belly and legs, darker muzzle and ears, small pointed erect ears, tail tightly curled over the back',
            ],

            // M5-R10-129: UKC S968 parti-coloured skin — pink with black spots (the portrait default), hairless variety.
            BreedType::AmericanHairlessTerrier => [
                'color_scheme' => 'parti-coloured pink skin with black spots',
                'eye_color' => 'brown',
                'fur_texture' => 'hairless, smooth skin',
                'markings' => 'black spots on pink skin, whiskers and eyebrow guard hairs only, V-shaped erect ears, natural undocked tail',
            ],
            // M5-R10-130: FCI S980 golden (the portrait default of the six common colours).
            BreedType::TibetanSpaniel => [
                'color_scheme' => 'golden',
                'eye_color' => 'dark brown',
                'fur_texture' => 'silky top coat of moderate length lying rather flat, fine dense undercoat',
                'markings' => 'mane on the neck, feathered pendant ears, plumed tail curled over the back, black nose',
            ],
            // M5-R10-131: FCI S985 black (the portrait default of the two standard colours).
            BreedType::BlackRussianTerrier => [
                'color_scheme' => 'black',
                'eye_color' => 'dark',
                'fur_texture' => 'rough, thick, slightly waved double coat with a soft dense undercoat',
                'markings' => 'abundant eyebrows, moustache and beard, triangular hanging ears, natural sabre-shaped tail, large black nose',
            ],
            // M5-R10-132: FCI S993 grey (the portrait default of the five standard colours).
            BreedType::NeapolitanMastiff => [
                'color_scheme' => 'grey',
                'eye_color' => 'dark',
                'fur_texture' => 'short, hard, dense coat of the same length all over',
                'markings' => 'loose skin with moderate head folds and dewlap, tight eyelids, small natural ears, natural sabre tail, dark grey nose',
            ],
            // M5-R10-133: FCI S1003 all colours permitted; black and tan (the portrait default of the six common colours).
            BreedType::FinnishLapphund => [
                'color_scheme' => 'black and tan',
                'eye_color' => 'dark brown',
                'fur_texture' => 'profuse long, harsh outer coat with a soft dense undercoat and a mane',
                'markings' => 'tan markings on the face, legs and chest, medium triangular erect ears, natural tail curved over the back',
            ],
            // M5-R10-134: standard colours only (FCI S1010: red, wheaten, black and tan or grizzle) — no white patches.
            BreedType::NorfolkTerrier => [
                'color_scheme' => 'red',
                'eye_color' => 'dark brown',
                'fur_texture' => 'hard, wiry, straight close-lying coat, longer and rougher on the neck and shoulders',
                'markings' => 'solid red coat without white patches, black nose, V-shaped drop ears',
            ],
            // M5-R10-135: the only Groenendael colour of FCI standard 15 (S831 "Only uniform black."), no white marks.
            BreedType::BelgianSheepdog => [
                'color_scheme' => 'black',
                'eye_color' => 'dark brown',
                'fur_texture' => 'long, smooth coat with a dense undercoat, a ruff, breeches and a plumed tail',
                'markings' => 'uniformly black coat without white marks, black nose, erect triangular ears',
            ],
            // M5-R10-136: the portrait-default colour of FCI standard 202 (S1023), never black pigment.
            BreedType::BraccoItaliano => [
                'color_scheme' => 'white with orange markings',
                'eye_color' => 'ochre',
                'fur_texture' => 'short, dense and glossy coat',
                'markings' => 'orange patches on a white coat, flesh-coloured nose, long pendant ears',
            ],
            // M5-R10-137: standard colours only (FCI S1030: black and tan, or self-coloured red) — never blue, fawn or white.
            BreedType::GermanPinscher => [
                'color_scheme' => 'black and tan',
                'eye_color' => 'dark brown',
                'fur_texture' => 'short, dense, smooth, close and shiny coat',
                'markings' => 'lacquer black with red-brown tan markings, black nose, natural V-shaped drop ears',
            ],
            // M5-R10-138: standard colours only (FCI S1035: blue, liver or sandy, with or without tan) — never white, black or merle.
            BreedType::BedlingtonTerrier => [
                'color_scheme' => 'blue',
                'eye_color' => 'dark brown',
                'fur_texture' => 'thick, linty, crisp coat standing well out from the skin',
                'markings' => 'slate blue-grey coat with a nearly white silky topknot, black nose, low-set filbert-shaped ears',
            ],
            // M5-R10-139: standard colours only (FCI S1043: blue of any shade, with or without black points) — never black, tan or white.
            BreedType::KerryBlueTerrier => [
                'color_scheme' => 'blue',
                'eye_color' => 'dark brown',
                'fur_texture' => 'soft, dense, wavy coat',
                'markings' => 'blue-grey coat with a full beard, black nose, thin V-shaped ears carried forward',
            ],
            // M5-R10-140: standard colours only (FCI S1051: whole-coloured red, red wheaten or yellow red).
            BreedType::IrishTerrier => [
                'color_scheme' => 'red',
                'eye_color' => 'dark brown',
                'fur_texture' => 'dense, wiry, broken coat',
                'markings' => 'whole-coloured red coat with a slight beard, black nose, small V-shaped ears dropping forward',
            ],
            // M5-R10-141: standard colours only (S1061: dark blue thickly mottled with black spots, with or without tan markings).
            BreedType::BluetickCoonhound => [
                'color_scheme' => 'dark blue ticked with black spots and tan markings',
                'eye_color' => 'dark brown',
                'fur_texture' => 'short, glossy, medium-coarse coat lying close',
                'markings' => 'black head and ears, tan markings over the eyes and on the cheeks and chest, long low-set hound ears',
            ],
            // M5-R10-142: standard colour only (FCI S1062: rich red and white only).
            BreedType::WelshSpringerSpaniel => [
                'color_scheme' => 'rich red and white',
                'eye_color' => 'hazel',
                'fur_texture' => 'straight, flat, silky coat with moderate feathering',
                'markings' => 'rich red patches on white, small vine-leaf-shaped ears hanging close to the cheeks, feathered legs',
            ],
            // M5-R10-143: standard colour default (FCI S1070: white with black and tan, tan or black markings, or all white).
            BreedType::SmoothFoxTerrier => [
                'color_scheme' => 'white with black and tan markings',
                'eye_color' => 'dark',
                'fur_texture' => 'straight, flat, smooth, hard and dense short coat',
                'markings' => 'black saddle and tan head markings on a white body, small V-shaped ears dropping forward, natural tail carried gaily',
            ],
            // M5-R10-144: standard colour default (FCI S1076: slate grey … with or without white markings; never merle).
            BreedType::BeardedCollie => [
                'color_scheme' => 'slate grey with white markings',
                'eye_color' => 'toning with the coat colour',
                'fur_texture' => 'long, flat, harsh and shaggy double coat, untrimmed',
                'markings' => 'white blaze, white chest, legs and tail tip, a long beard, medium-sized drooping ears',
            ],
            // M5-R10-145: FCI S1085 "Any colour or combination of colours is permissible. Brindles are undesirable."
            // (AKC S1091 colour list; fawn = default).
            BreedType::Saluki => [
                'color_scheme' => 'fawn',
                'eye_color' => 'dark to hazel',
                'fur_texture' => 'smooth, soft, silky coat with feathering on the ears, legs and tail',
                'markings' => 'long feathered ears, natural long tail carried in a curve, never brindle',
            ],
            // M5-R10-146: FCI S1094 "Solid black, grey, brown, fawn, pale fawn, white or more or less pied." (black = default).
            BreedType::Barbet => [
                'color_scheme' => 'solid black',
                'eye_color' => 'dark brown',
                'fur_texture' => 'long, thick, woolly and curly coat in a natural state, with a beard',
                'markings' => 'long low-set ears covered by long hair, natural tail with a slight hook at the tip, never shaved',
            ],
            // M5-R10-147: FCI S1100 "White markings always accompany the main colour." (red with white markings = default).
            BreedType::IcelandicSheepdog => [
                'color_scheme' => 'red with white markings',
                'eye_color' => 'dark brown',
                'fur_texture' => 'thick, weather-resistant double coat with a soft undercoat',
                'markings' => 'white blaze, collar, chest, socks and tail tip, erect triangular ears, bushy tail curled over the back',
            ],
            // Unreachable: generateInitialPetDna() refuses non-dogs.
            BreedType::DomesticCat, BreedType::MaineCoon, BreedType::BritishShorthair, BreedType::Ragdoll, BreedType::SiberianCat, BreedType::NorwegianForestCat, BreedType::Bengal => throw new \InvalidArgumentException("No DNA v1 traits for {$breed->value}."),
        };
    }

    // ──────────────────────────────────────────────────────────────
    //  Reference image (synchronous — call only from a queued job)
    // ──────────────────────────────────────────────────────────────

    /**
     * Generate the canonical reference image for a pet with the configured
     * profile (config media.reference_image_profile — Nano Banana Pro since
     * 2026-10-05). Every call passes the spend cap first and is recorded in
     * ai_spend_ledger (M4-07), linked to the pet_media slot.
     *
     * @return array{url: string, profile: string}|null fal.media URL of the image, or null on a retryable failure
     *
     * @throws AiCallException for failures a retry cannot fix (budget cap, fal balance, profile disabled)
     */
    public function generateReferenceImage(string $prompt, int $seed, ?int $petId = null, ?string $negativePrompt = null, ?int $petMediaId = null): ?array
    {
        if (! $this->isEnabled()) {
            return null;
        }

        $profile = $this->profiles->referenceImage();

        try {
            $result = $this->gateway->run(
                $profile,
                $profile->imageInput($prompt, $seed, $negativePrompt),
                AiSpendPurpose::ReferenceImage,
                petId: $petId,
                petMediaId: $petMediaId,
            );
        } catch (AiCallException $e) {
            if ($e->retryable()) {
                Log::error('FalAiService: reference image generation failed', ['pet_id' => $petId, 'reason' => $e->reason->value]);

                return null;
            }

            throw $e;
        }

        $url = $result['body']['images'][0]['url'] ?? null;

        if (! is_string($url) || ! $this->isAllowedMediaUrl($url)) {
            Log::error('FalAiService: reference image response had no usable URL', ['pet_id' => $petId]);

            return null;
        }

        return ['url' => $url, 'profile' => $profile->key];
    }

    /**
     * Life-stage growth (M5-R01): the next reference image as an EDIT of the
     * previous one (image-to-image, profile media.stage_edit_profile — Nano
     * Banana Pro Edit), so the dog keeps its identity. Same budget / ledger
     * as a reference image. Returns null when the profile is disabled (the
     * caller falls back to text-to-image) or on a retryable failure.
     *
     * @return array{url: string, profile: string}|null
     *
     * @throws AiCallException budget / balance / non-retryable failures
     */
    public function editReferenceImage(string $prompt, string $sourceImageUrl, int $seed, ?int $petId = null, ?int $petMediaId = null): ?array
    {
        return $this->editImageWith($this->profiles->stageEdit(), $prompt, $sourceImageUrl, $seed, $petId, $petMediaId);
    }

    /**
     * M5-T08: a state's KEY IMAGE (M5-T09 / T10: or a POSE image) as an edit of the
     * stage's reference image (profile media.state_media.keyframe_profile — Nano Banana
     * Pro Edit, David 2026-10-21). Same budget / ledger as every image (purpose
     * reference_image).
     *
     * Fix 2026-10-28 (David): submitted to fal's QUEUE with the signed webhook, like the
     * videos — the sync endpoint often took > 60 s, the job timed out and every paid try
     * was thrown away. The result (`images[0].url`) arrives on the webhook (or media:sweep
     * polls `status_url` / `response_url`). Call only from a queued job, never inside a
     * transaction.
     *
     * @return array{request_id: string, status_url: string|null, response_url: string|null, profile: string}
     *
     * @throws AiCallException (Disabled when fal or the profile is off)
     */
    public function submitKeyframe(string $prompt, string $sourceImageUrl, int $seed, ?int $petId = null, ?int $petMediaId = null): array
    {
        $profile = $this->profiles->keyframe();

        if (! $this->isEnabled() || $profile === null) {
            throw new AiCallException(AiCallFailure::Disabled);
        }

        $submitted = $this->gateway->submit(
            $profile,
            $profile->editInput($prompt, $sourceImageUrl, $seed),
            AiSpendPurpose::ReferenceImage,
            $this->webhookUrl(),
            petId: $petId,
            petMediaId: $petMediaId,
            // Well below GeneratePetKeyframe::$timeout (75 s): fal's queue answers at once.
            timeoutSeconds: self::KEYFRAME_SUBMIT_TIMEOUT_SECONDS,
        );

        return [
            'request_id' => $submitted['request_id'],
            'status_url' => $submitted['status_url'],
            'response_url' => $submitted['response_url'],
            'profile' => $profile->key,
        ];
    }

    // ──────────────────────────────────────────────────────────────
    //  M6-W03 item content (queued at fal like key images; purpose item_media)
    // ──────────────────────────────────────────────────────────────

    /**
     * M6-W03: the CATALOGUE picture of an item design — text-to-image (media.item_media.picture_profile,
     * square), queued with the signed webhook (`images[0].url`). Call only from a queued job.
     *
     * @return array{request_id: string, status_url: string|null, response_url: string|null, profile: string}
     *
     * @throws AiCallException (Disabled when fal or the profile is off)
     */
    public function submitItemPicture(string $prompt, int $seed, int $itemMediaId): array
    {
        $profile = $this->profiles->itemPicture();

        if (! $this->isEnabled() || $profile === null) {
            throw new AiCallException(AiCallFailure::Disabled);
        }

        $input = $profile->imageInput($prompt, $seed);
        if (array_key_exists('aspect_ratio', $input)) {
            $input['aspect_ratio'] = (string) config('media.item_media.picture_aspect_ratio', '1:1');
        }

        return $this->submitItem($profile, $input, $itemMediaId, self::KEYFRAME_SUBMIT_TIMEOUT_SECONDS);
    }

    /**
     * M6-W03: the KEY IMAGE of an item — an edit of the stage's reference image (first
     * reference) with the animal and the item; `$designPictureUrl` (the design's stored
     * catalogue picture) is passed as a SECOND reference image when the profile takes a list
     * (Nano Banana Pro Edit `image_urls`), so the object looks like its catalogue picture.
     *
     * @return array{request_id: string, status_url: string|null, response_url: string|null, profile: string}
     *
     * @throws AiCallException (Disabled when fal or the profile is off)
     */
    public function submitItemImage(string $prompt, string $referenceImageUrl, ?string $designPictureUrl, int $seed, ?int $petId, int $itemMediaId): array
    {
        $profile = $this->profiles->itemImage();

        if (! $this->isEnabled() || $profile === null) {
            throw new AiCallException(AiCallFailure::Disabled);
        }

        $input = $profile->editInput($prompt, $referenceImageUrl, $seed);
        if ($designPictureUrl !== null && is_array($input[$profile->imageParam] ?? null)) {
            $input[$profile->imageParam][] = $designPictureUrl;
        }

        return $this->submitItem($profile, $input, $itemMediaId, self::KEYFRAME_SUBMIT_TIMEOUT_SECONDS, $petId);
    }

    /**
     * M6-W03: the CLIP of an item — the state video profile at `clip_seconds.item`, start frame =
     * the item key image ONLY (like the state loops since 2026-10-23: never the same image as
     * end frame — Kling froze such clips).
     *
     * @return array{request_id: string, status_url: string|null, response_url: string|null, profile: string, duration_seconds: int}
     *
     * @throws AiCallException
     */
    public function submitItemClip(string $prompt, string $negativePrompt, string $startImageUrl, ?int $petId, int $itemMediaId, ?string $videoProfile = null): array
    {
        // David 2026-12-08: a clip whose check found gear on the animal uses its own profile
        // (item_media.video_profile = media.item_media.gear_fallback_video_profile) at that profile's length.
        $profile = filled($videoProfile) ? $this->profiles->video((string) $videoProfile) : $this->profiles->clipVideo('item');

        if (! $this->isEnabled()) {
            throw new AiCallException(AiCallFailure::Disabled);
        }

        $submitted = $this->submitItem($profile, $profile->videoInput($startImageUrl, $prompt, $negativePrompt), $itemMediaId, 120, $petId);

        return $submitted + ['duration_seconds' => $profile->durationSeconds];
    }

    /**
     * @param  array<string, mixed>  $input
     * @return array{request_id: string, status_url: string|null, response_url: string|null, profile: string}
     */
    private function submitItem(ModelProfile $profile, array $input, int $itemMediaId, int $timeoutSeconds, ?int $petId = null): array
    {
        $submitted = $this->gateway->submit(
            $profile,
            $input,
            AiSpendPurpose::ItemMedia,
            $this->webhookUrl(),
            petId: $petId,
            timeoutSeconds: $timeoutSeconds,
            itemMediaId: $itemMediaId,
        );

        return [
            'request_id' => $submitted['request_id'],
            'status_url' => $submitted['status_url'],
            'response_url' => $submitted['response_url'],
            'profile' => $profile->key,
        ];
    }

    /** The fal queue answers a submit within a second or two; a hung one is cut well before the job timeout. */
    public const KEYFRAME_SUBMIT_TIMEOUT_SECONDS = 30;

    /**
     * @return array{url: string, profile: string}|null
     *
     * @throws AiCallException
     */
    private function editImageWith(?ModelProfile $profile, string $prompt, string $sourceImageUrl, int $seed, ?int $petId, ?int $petMediaId): ?array
    {
        if (! $this->isEnabled() || $profile === null) {
            return null;
        }

        try {
            $result = $this->gateway->run(
                $profile,
                $profile->editInput($prompt, $sourceImageUrl, $seed),
                AiSpendPurpose::ReferenceImage,
                petId: $petId,
                petMediaId: $petMediaId,
            );
        } catch (AiCallException $e) {
            if ($e->retryable()) {
                Log::error('FalAiService: stage image edit failed', ['pet_id' => $petId, 'reason' => $e->reason->value]);

                return null;
            }

            throw $e;
        }

        $url = $result['body']['images'][0]['url'] ?? null;

        if (! is_string($url) || ! $this->isAllowedMediaUrl($url)) {
            Log::error('FalAiService: stage image edit response had no usable URL', ['pet_id' => $petId]);

            return null;
        }

        return ['url' => $url, 'profile' => $profile->key];
    }

    // ──────────────────────────────────────────────────────────────
    //  State videos (asynchronous via queue API + signed webhook)
    // ──────────────────────────────────────────────────────────────

    /**
     * Submit an image-to-video job (profile media.state_video_profile — Kling
     * 3.0 Pro, 5 s, no audio) for one pet_media video slot. The result
     * arrives on the signed webhook and is matched by request_id. Call only
     * from a queued job (SubmitPetStateVideo), never inside a transaction.
     *
     * @return array{request_id: string, profile: string, duration_seconds: int}
     *
     * @throws AiCallException
     */
    public function submitStateVideo(Pet $pet, PetStateEnum $state, string $startImageUrl, ?int $petMediaId = null): array
    {
        $dna = is_array($pet->pet_dna) ? $pet->pet_dna : [];
        $breedKey = (string) ($dna['breed'] ?? $pet->breed_type->value);
        // DNA v2 traits describe the dog; v1 pets rely on the start image alone.
        $traits = (int) ($dna['version'] ?? 1) >= 2 && is_array($dna['traits'] ?? null) ? $dna['traits'] : [];

        return $this->submitStateVideoFor($breedKey, $traits, $pet->life_stage, $state, $startImageUrl, $pet->id, $petMediaId);
    }

    /**
     * submitStateVideo() from breed + traits + stage — also for a shared look
     * of the free-pet pool (M4-10: no pet, the ledger row links the look's
     * pet_media row).
     *
     * @param  array<string, string>  $traits
     * @return array{request_id: string, profile: string, duration_seconds: int}
     *
     * @throws AiCallException
     */
    public function submitStateVideoFor(string $breedKey, array $traits, ?LifeStage $stage, PetStateEnum $state, string $startImageUrl, ?int $petId = null, ?int $petMediaId = null): array
    {
        $profile = $this->profiles->stateVideo();
        // M5-R06-07: cat templates for a cat (videoPrompt throws for a state the species never has).
        $species = PetAppearancePrompt::speciesOf($breedKey);

        $submitted = $this->gateway->submit(
            $profile,
            // David 2026-11-19: a sleep clip gets the calm sleep negative (no waking, head lifting, tail, twitching).
            $profile->videoInput($startImageUrl, $this->prompts->videoPrompt($breedKey, $state, $traits, $stage),
                $state === PetStateEnum::Sleeping ? $this->prompts->sleepNegativePrompt($species) : $this->prompts->videoNegativePrompt($species)),
            AiSpendPurpose::StateVideo,
            $this->webhookUrl(),
            petId: $petId,
            petMediaId: $petMediaId,
        );

        return [
            'request_id' => $submitted['request_id'],
            'profile' => $profile->key,
            'duration_seconds' => $profile->durationSeconds,
        ];
    }

    /**
     * M5-T08: a state's LOOP video — start frame = the state's key image. Fix
     * 2026-10-23 (David »uredi«): sent with the START frame only. Kling 3.0 Pro
     * given the same image as `end_image_url` returned an almost frozen clip
     * (production pet #8, mean frame difference ~0.08 / 255), so a loop now gets
     * a clearly-visible-motion prompt that ends close to the start pose instead
     * (recipe `start_only`; the seam is no longer pixel-identical).
     *
     * Frugal clips C (David 2026-10-30): `$short` = a low-motion loop made with the
     * `state_short` length (3 s, media.state_media.clip_seconds) — the server serves its
     * ffmpeg ping-pong. The caller decides (MediaEntitlementService::shortLoop).
     *
     * David 2026-11-19: the Sleeping loop is a calm sleep clip with its own negative prompt;
     * `$variant` = PetMedia::sleepVariant() (1 on the automatic regeneration after a failed check).
     *
     * @param  array<string, string>  $traits
     * @return array{request_id: string, profile: string, duration_seconds: int, recipe: string|null}
     *
     * @throws AiCallException
     */
    public function submitLoopVideoFor(string $breedKey, array $traits, ?LifeStage $stage, PetStateEnum $state, string $keyImageUrl, ?int $petId = null, ?int $petMediaId = null, bool $short = false, int $variant = 0): array
    {
        $profile = $short ? $this->profiles->clipVideo('state_short') : $this->profiles->stateVideo();
        $prompt = $this->prompts->loopVideoPrompt($breedKey, $state, $traits, $stage, $variant);
        $negative = $state === PetStateEnum::Sleeping ? $this->prompts->sleepNegativePrompt(PetAppearancePrompt::speciesOf($breedKey)) : null;

        return $this->submitClip($profile, $breedKey, $prompt, $keyImageUrl, $keyImageUrl, $petId, $petMediaId, sameFrame: true, negative: $negative);
    }

    /**
     * M5-T08: a TRANSITION clip — start = key image of the source state, end =
     * key image of the target state (played once on a state change). Without
     * an end-frame profile only the start frame is sent (the prompt names the end pose).
     *
     * @param  array<string, string>  $traits
     * @return array{request_id: string, profile: string, duration_seconds: int}
     *
     * @throws AiCallException
     */
    public function submitTransitionFor(string $breedKey, array $traits, ?LifeStage $stage, PetTransition $transition, string $startImageUrl, string $endImageUrl, ?int $petId = null, ?int $petMediaId = null): array
    {
        $prompt = $this->prompts->transitionVideoPrompt($breedKey, $transition, $traits, $stage);

        return $this->submitClip($this->profiles->clipVideo('transition'), $breedKey, $prompt, $startImageUrl, $endImageUrl, $petId, $petMediaId);
    }

    /**
     * M5-T09 / T10: a school / game PHASE clip (3 s — media.state_media.clip_seconds,
     * David 2026-10-21): start = the clip's start pose, end = its end pose (Kling 3.0 Pro
     * `end_image_url`). Played once by the app, held on the last frame. A clip whose
     * start and end pose are the same picture (PetPhaseClip::sharesFrames) is sent
     * with the start frame only (fix 2026-10-23, see submitLoopVideoFor).
     *
     * @param  array<string, string>  $traits
     * @return array{request_id: string, profile: string, duration_seconds: int, recipe: string|null}
     *
     * @throws AiCallException
     */
    public function submitPhaseClipFor(string $breedKey, array $traits, ?LifeStage $stage, PetPhaseClip $clip, string $startImageUrl, string $endImageUrl, ?int $petId = null, ?int $petMediaId = null): array
    {
        $prompt = $this->prompts->phaseVideoPrompt($breedKey, $clip, $traits, $stage);

        return $this->submitClip($this->profiles->clipVideo($clip->purpose()), $breedKey, $prompt, $startImageUrl, $endImageUrl, $petId, $petMediaId, sameFrame: $clip->sharesFrames());
    }

    /**
     * THE one place that decides whether a clip gets an end frame (fix 2026-10-23):
     * same start and end picture (a loop, a same-pose phase clip, or two identical
     * URLs) → no `end_image_url` — Kling 3.0 Pro freezes such a clip; different
     * pictures (transitions, performing, ball running / fetching, wand stalking /
     * catching) → the end frame as before.
     */
    public static function endFrameUrl(string $startImageUrl, ?string $endImageUrl, bool $sameFrame): ?string
    {
        return $sameFrame || $endImageUrl === $startImageUrl ? null : $endImageUrl;
    }

    /**
     * @return array{request_id: string, profile: string, duration_seconds: int, recipe: string|null}
     *
     * @throws AiCallException
     */
    private function submitClip(ModelProfile $profile, string $breedKey, string $prompt, string $startImageUrl, ?string $endImageUrl, ?int $petId, ?int $petMediaId, bool $sameFrame = false, ?string $negative = null): array
    {
        $species = PetAppearancePrompt::speciesOf($breedKey);
        $end = self::endFrameUrl($startImageUrl, $endImageUrl, $sameFrame);
        $startOnly = $end === null;

        if ($startOnly && ! $sameFrame && $endImageUrl !== null) {
            // QA #361 m4: two different frames resolved to the same picture — sent start-only
            // (would freeze otherwise); the prompt still names an end frame, so log it.
            Log::warning('FalAiService: clip frames resolved to the same image — sent without end frame', ['pet_id' => $petId, 'pet_media_id' => $petMediaId]);
        }
        // A start-only clip must move: no "fast motion" in its negative prompt (loop / same-pose phase).
        $negative ??= $startOnly ? $this->prompts->loopNegativePrompt($species) : $this->prompts->videoNegativePrompt($species);

        $submitted = $this->gateway->submit(
            $profile,
            $profile->videoInput($startImageUrl, $prompt, $negative, $end),
            AiSpendPurpose::StateVideo,
            $this->webhookUrl(),
            petId: $petId,
            petMediaId: $petMediaId,
        );

        return [
            'request_id' => $submitted['request_id'],
            'profile' => $profile->key,
            'duration_seconds' => $profile->durationSeconds,
            // pet_media.recipe: `start_only` = made from the start frame alone (fix 2026-10-23).
            'recipe' => $startOnly ? PetMedia::RECIPE_START_ONLY : null,
        ];
    }

    // ──────────────────────────────────────────────────────────────
    //  Webhook payload
    // ──────────────────────────────────────────────────────────────

    /**
     * Interpret a (signature-verified) fal.ai webhook body.
     *
     * Format: {request_id, gateway_request_id, status: "OK"|"ERROR", payload, error?}
     *
     * `$image` (fix 2026-10-28): the request was a queued key / pose image — the result
     * is `payload.images[0].url` instead of `payload.video.url`. `url` is the media URL
     * either way; `video_url` mirrors it for videos (AI Lab).
     *
     * @param  array<string, mixed>  $body
     * @return array{ok: bool, url: string|null, video_url: string|null, error: string|null, reason: AiCallFailure|null}
     */
    public function parseWebhookResult(array $body, bool $image = false): array
    {
        if (($body['status'] ?? null) !== 'OK') {
            $error = $body['error'] ?? 'fal.ai reported an error';
            // Fix 2026-11-02: an ERROR webhook carries fal's `payload.detail` (e.g. type
            // `no_media_generated`) — keep it, the activity retry picks its strategy from it.
            // A plain-text detail keeps the earlier message (only the structured list carries the type).
            $detail = is_array($body['payload'] ?? null) ? ($body['payload']['detail'] ?? null) : null;
            $error = is_string($error) ? $error : 'fal.ai reported an error';

            return ['ok' => false, 'url' => null, 'video_url' => null, 'error' => is_array($detail) ? FalGateway::describeError($detail, $error) : $error, 'reason' => AiCallFailure::GenerationFailed];
        }

        $payload = is_array($body['payload'] ?? null) ? $body['payload'] : [];
        $url = $image ? ($payload['images'][0]['url'] ?? null) : ($payload['video']['url'] ?? null);

        if (! is_string($url) || ! $this->isAllowedMediaUrl($url)) {
            return ['ok' => false, 'url' => null, 'video_url' => null, 'error' => 'Missing or untrusted '.($image ? 'image' : 'video').' URL in payload', 'reason' => AiCallFailure::InvalidResponse];
        }

        return ['ok' => true, 'url' => $url, 'video_url' => $image ? null : $url, 'error' => null, 'reason' => null];
    }

    /**
     * Only accept HTTPS media served from fal.ai-owned hosts. Defence in depth:
     * a URL shown full-screen to a child must never point somewhere arbitrary.
     */
    public function isAllowedMediaUrl(string $url): bool
    {
        // Characters that parse differently in PHP vs. WHATWG URL parsers (React Native,
        // browsers) — e.g. "https://evil.com\\@v3.fal.media" — are rejected outright.
        if ($url === '' || strlen($url) > 2048 || preg_match('/[\\\\@\s]/', $url) === 1) {
            return false;
        }

        $parts = parse_url($url);

        if ($parts === false
            || strtolower($parts['scheme'] ?? '') !== 'https'
            || empty($parts['host'])
            || isset($parts['user']) || isset($parts['pass']) || isset($parts['port'])) {
            return false;
        }

        $host = strtolower($parts['host']);

        foreach ((array) config('services.fal_ai.media_hosts', ['fal.media']) as $allowed) {
            $allowed = strtolower((string) $allowed);
            if ($host === $allowed || str_ends_with($host, '.'.$allowed)) {
                return true;
            }
        }

        return false;
    }

    // ──────────────────────────────────────────────────────────────
    //  Config helpers
    // ──────────────────────────────────────────────────────────────

    public function webhookUrl(): string
    {
        return rtrim((string) config('app.url'), '/').'/api/webhooks/fal-ai';
    }
}
