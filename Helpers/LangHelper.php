<?php

namespace Okay\Modules\RokaStudio\RestApi\Helpers;

use Okay\Core\EntityFactory;
use Okay\Entities\LanguagesEntity;
use Okay\Core\Languages;

class LangHelper
{
    private $entityFactory;
    private $languagesEntity;
    private $lang;

    public function __construct(EntityFactory $entityFactory, Languages $lang)
    {
        $this->entityFactory = $entityFactory;
        $this->languagesEntity = $entityFactory->get(LanguagesEntity::class);
        $this->lang = $lang;
    }

    /**
     * Detect language based on ?lang=xx
     * Switch internal CMS language
     */
    public function applyRequestLang(?string $code): int
    {
        if (!$code) {
            return $this->lang->getLangId(); // default lang
        }

        $lang = $this->languagesEntity->findOne(['code' => $code]);
        if (!$lang) {
            return $this->lang->getLangId();
        }

        $this->lang->setLangId((int)$lang->id);

        return (int)$lang->id;
    }

    /**
     * Get all available languages
     */
    public function getAllLangs(): array
    {
        return $this->languagesEntity->find();
    }

    /**
     * Build lang data for POST/PUT
     */
    public function extractTranslations(array $data): array
    {
        return $data['translations'] ?? [];
    }
}
