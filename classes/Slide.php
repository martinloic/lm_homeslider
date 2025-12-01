<?php
class Slide extends ObjectModel {
    public $id_lm_homeslider_slide;
    public $id_shop;
    public $position = 1;
    public $active = 1;
    public $background_color;
    public $cta_color;
    public $cta_background_color;
    public $text_color;

    public $image_1;
    public $image_2;
    public $image_3;
    public $url;

    public $date_start;
    public $date_end;
    public $groups_id;

    public $title;
    public $description;
    public $cta_text;


    /**
     * @see ObjectModel::$definition
     */
    public static $definition = array(
        'table' => 'lm_homeslider_slide',
        'primary' => 'id_lm_homeslider_slide',
        'multilang' => true,
        'multishop' => true,
        'fields' => array(
            'id_shop' => array('type' => self::TYPE_INT, 'validate' => 'isUnsignedId'),
            'position' => array('type' => self::TYPE_INT, 'validate' => 'isUnsignedInt', 'required' => true),
            'active' => array('type' => self::TYPE_BOOL, 'validate' => 'isBool', 'required' => true),
            'background_color' => array('type' => self::TYPE_STRING, 'validate' => 'isColor'),
            'cta_color' => array('type' => self::TYPE_STRING, 'validate' => 'isColor'),
            'cta_background_color' => array('type' => self::TYPE_STRING, 'validate' => 'isColor'),
            'text_color' => array('type' => self::TYPE_STRING, 'validate' => 'isColor'),

            // Champs simples
            'image_1' => array('type' => self::TYPE_STRING, 'validate' => 'isFileName'),
            'image_2' => array('type' => self::TYPE_STRING, 'validate' => 'isFileName'),
            'image_3' => array('type' => self::TYPE_STRING, 'validate' => 'isFileName'),
            'url' => array('type' => self::TYPE_STRING, 'validate' => 'isUrl', 'size' => 255),

            'date_start' =>         ['type' => self::TYPE_DATE, 'validate' => 'isDate'],
            'date_end' =>           ['type' => self::TYPE_DATE, 'validate' => 'isDate'],
            'groups_id' =>          ['type' => self::TYPE_STRING, 'validate' => 'isJson'],

            // Champs multilingues
            'title' => array('type' => self::TYPE_STRING, 'lang' => true, 'validate' => 'isGenericName', 'size' => 255),
            'description' => array('type' => self::TYPE_STRING, 'lang' => true, 'validate' => 'isGenericName', 'size' => 255),
            'cta_text' => array('type' => self::TYPE_STRING, 'lang' => true, 'validate' => 'isGenericName', 'size' => 255),
        ),
    );

    public static function getAllSlides($id_lang) {
        $id_shop = (int)Context::getContext()->shop->id;

        $sql = new DbQuery();
        $sql->select('s.*, sl.*');
        $sql->from('lm_homeslider_slide', 's');
        $sql->innerJoin('lm_homeslider_slide_lang', 'sl', 's.id_lm_homeslider_slide = sl.id_lm_homeslider_slide AND sl.id_lang = '.(int)$id_lang);
        $sql->where('s.id_shop = '.(int)$id_shop);
        $sql->orderBy('s.position ASC');

        return Db::getInstance(_PS_USE_SQL_SLAVE_)->executeS($sql);
    }

    /**
     * Récupère tous les slides actifs pour le shop actuel, triés par position
     * @param int $id_lang
     * @return array
     */
    public static function getActiveSlides($id_lang)
    {
        $context = Context::getContext();
        $id_shop = (int)$context->shop->id;
        $group = Group::getCurrent();
        $id_group = (int)($group ? $group->id : Configuration::get('PS_UNIDENTIFIED_GROUP'));
        $now = date('Y-m-d H:i:s');

        if ($id_group === 0) {
            $id_group = (int)Configuration::get('PS_UNIDENTIFIED_GROUP');
        }
        // $sql = new DbQuery();
        // $sql->select('s.*, sl.*');
        // $sql->from('lm_homeslider_slide', 's');
        // $sql->innerJoin('lm_homeslider_slide_lang', 'sl', 's.id_lm_homeslider_slide = sl.id_lm_homeslider_slide AND sl.id_lang = '.(int)$id_lang);
        // $sql->where('s.id_shop = '.(int)$id_shop);
        // $sql->where('s.active = 1');
        // $sql->where('s.date_start = 1');
        // $sql->orderBy('s.position ASC');

        // return Db::getInstance(_PS_USE_SQL_SLAVE_)->executeS($sql);

        $sql = '
            SELECT *
            FROM `'._DB_PREFIX_.'lm_homeslider_slide` s
            INNER JOIN `'._DB_PREFIX_.'lm_homeslider_slide_lang` sl ON (s.`id_lm_homeslider_slide` = sl.`id_lm_homeslider_slide` AND sl.`id_lang` = '.(int)$id_lang.')
            WHERE s.`id_shop` = '.(int)$id_shop.'
            AND s.`active` = 1
            
            /* Vérification des dates (si date_start est vide (0000-00-00) OU si la date est passée) */
            AND (s.`date_start` IS NULL OR s.`date_start` = "0000-00-00 00:00:00" OR s.`date_start` <= "'.pSQL($now).'")
            
            /* Vérification de la date de fin (si date_end est vide (0000-00-00) OU si la date n\'est pas encore atteinte) */
            AND (s.`date_end` IS NULL OR s.`date_end` = "0000-00-00 00:00:00" OR s.`date_end` >= "'.pSQL($now).'")
            
            /* Vérification des groupes : Visible si groups_id est NULL/Vide OU si le groupe de l\'utilisateur est dans le JSON */
            AND (s.`groups_id` IS NULL OR s.`groups_id` = "" OR s.`groups_id` LIKE "%\"'.(int)$id_group.'\"%")
            
            ORDER BY s.`position` ASC';

        return Db::getInstance(_PS_USE_SQL_SLAVE_)->executeS($sql);    }
}
