<?php
if(!defined('_PS_VERSION_'))
    exit;

require_once(_PS_MODULE_DIR_.'lm_homeslider/classes/Slide.php');

class lm_homeslider extends Module {
    public function __construct() {
        $this->name = 'lm_homeslider';
        $this->tab = 'advertising_marketing';
        $this->version = '1.0.0';
        $this->author = 'Loïc Martin';
        $this->need_instance = 0;
        $this->bootstrap = true;

        parent::__construct();

        $this->displayName = $this->l('LM - Home Slider');
        $this->description = $this->l('Display a slider on the home page.');
        $this->ps_versions_compliancy = array('min' => '1.7', 'max' => _PS_VERSION_);

        $this->config_images_path = _PS_MODULE_DIR_.$this->name.'/views/img/';
    }

    public function install() {
        $sql = $this->getInstallSql();

        return (parent::install() &&
            $this->executeSql($sql) &&
            $this->registerHook('displayHome') &&
            $this->registerHook('header')
        );
    }

    /**
     * Uninstall module
     */
    public function uninstall() {
        $sql = [];
        $sql[] = 'DROP TABLE IF EXISTS `'._DB_PREFIX_.'lm_homeslider_slide`;';
        $sql[] = 'DROP TABLE IF EXISTS `'._DB_PREFIX_.'lm_homeslider_slide_lang`;';

        $result = true;
        foreach ($sql as $query) {
            $result &= Db::getInstance()->execute($query);
        }

        return (
            parent::uninstall() &&
            $result
        ); 
    }

    /**
     * Create tables
     * @return string
     */
    protected function getInstallSql() {
        $sql = 'CREATE TABLE IF NOT EXISTS `'._DB_PREFIX_.'lm_homeslider_slide` (
            `id_lm_homeslider_slide` INT(10) UNSIGNED NOT NULL AUTO_INCREMENT,
            `id_shop` INT(10) UNSIGNED NOT NULL,
            `position` INT(10) UNSIGNED NOT NULL DEFAULT \'0\',
            `active` TINYINT(1) UNSIGNED NOT NULL DEFAULT \'1\',
            `image_1` VARCHAR(255) NULL,
            `image_2` VARCHAR(255) NULL,
            `image_3` VARCHAR(255) NULL,
            `background_color` VARCHAR(255) NULL,
            `cta_color` VARCHAR(255) NULL,
            `cta_background_color` VARCHAR(255) NULL,
            `text_color` VARCHAR(255) NULL,
            `url` VARCHAR(255) NULL,
            `date_start` DATETIME NULL,
            `date_end` DATETIME NULL,
            `groups_id` VARCHAR(255) NULL,
            PRIMARY KEY (`id_lm_homeslider_slide`)
            ) ENGINE='._MYSQL_ENGINE_.' DEFAULT CHARSET=utf8;';
            // TODO : add new middle_image, cta_background_color

        $sql .= 'CREATE TABLE IF NOT EXISTS `'._DB_PREFIX_.'lm_homeslider_slide_lang` (
            `id_lm_homeslider_slide` INT(10) UNSIGNED NOT NULL,
            `id_lang` INT(10) UNSIGNED NOT NULL,
            `title` VARCHAR(255) NULL,
            `description` VARCHAR(255) NULL,
            `cta_text` VARCHAR(255) NULL,
            PRIMARY KEY (`id_lm_homeslider_slide`, `id_lang`)
            ) ENGINE='._MYSQL_ENGINE_.' DEFAULT CHARSET=utf8;';

        return $sql;
    }

    /**
     * Execute SQL queries
     * @param string $sql
     * @return bool
     */
    protected function executeSql($sql) {
        $queries = explode(';', $sql);
        $result = true;
        
        foreach ($queries as $query) {
            $query = trim($query);
            if (!empty($query)) {
                $result &= Db::getInstance()->execute($query);
            }
        }
        return $result;
    }

    /**
     * Add CSS and JS files in header
     */
    public function hookHeader() {
        $controller_name = $this->context->controller->php_self;
        if ($controller_name === 'index') {
            $this->context->controller->registerStylesheet(
                'swiper-bundle-css',
                'modules/' . $this->name . '/views/assets/css/swiper-bundle.min.css',
                [
                    'media' => 'all',
                    'priority' => 150,
                ]
            );

            $this->context->controller->registerStylesheet(
                'lm-homeslider-styles',
                'modules/' . $this->name . '/views/assets/css/styles.css',
                [
                    'media' => 'all',
                    'priority' => 200,
                ]
            );
            
            $this->context->controller->registerJavascript(
                'swiper-bundle-js',
                'modules/' . $this->name . '/views/assets/js/swiper-bundle.min.js',
                [
                    'position' => 'bottom',
                    'priority' => 150,
                ]
            );

            $this->context->controller->registerJavascript(
                'lm-homeslider-js',
                'modules/' . $this->name . '/views/assets/js/scripts.js',
                [
                    'position' => 'bottom',
                    'priority' => 200,
                    'dependencies' => ['swiper-bundle-js'],
                ]
            );    
        }
    }

    /**
     * Display the slider on the home page
     */
    public function hookDisplayHome($params) {
        $id_lang = $this->context->language->id;
        $slides = Slide::getActiveSlides($id_lang); 
        
        if (!$slides) {
        return;
        }

        foreach ($slides as &$slide) {
            if (!empty($slide['image_1'])) {
                $slide['image_url_1'] = $this->_path . 'views/img/' . $slide['image_1'];
            }
            if (!empty($slide['image_2'])) {
                $slide['image_url_2'] = $this->_path . 'views/img/' . $slide['image_2'];
            }
            if (!empty($slide['image_3'])) {
                $slide['image_url_3'] = $this->_path . 'views/img/' . $slide['image_3'];
            }
        }
        unset($slide);

        $this->context->smarty->assign([
        'slides' => $slides,
        ]);

        return $this->display(__FILE__, 'views/templates/hook/slider_content.tpl');
    }


    /**
     * Get the content of the module in the back office
     */
    public function getContent() {
        $output = '';

        // 1. Traitement des formulaires (ajout, modification, suppression)
        if (Tools::isSubmit('submitSlide') || Tools::isSubmit('delete'.$this->name) || Tools::isSubmit('statusSlide') || Tools::isSubmit('updatePosition') || Tools::isSubmit('delete_image_1') || Tools::isSubmit('delete_image_2') || Tools::isSubmit('delete_image_3')) {
            $output .= $this->postProcess();
        }
        
        if (!is_writable($this->config_images_path)) {
            $output .= $this->displayError($this->l('Please grant write permission to the folder: ').$this->config_images_path);
        }

        if (Tools::getValue('addSlide') || Tools::getValue('id_lm_homeslider_slide')) {
            return $output.$this->renderAddForm();
        }

        return $output.$this->renderList();
    }

    /**
     * Process the data sent by the form (CRUD)
     */
    protected function postProcess() {
        $output = '';
        $id_slide = (int)Tools::getValue('id_lm_homeslider_slide');
        $slide = new Slide($id_slide);
        
        if (Validate::isLoadedObject($slide)) {
            if (Tools::isSubmit('delete_image_1')) {
                if (!empty($slide->image_1)) {
                    @unlink($this->config_images_path . $slide->image_1);
                    $slide->image_1 = '';
                    $slide->update(); // Sauvegarder l'objet pour vider le champ DB
                    $output .= $this->displayConfirmation($this->l('Image 1 deleted successfully.'));
                    // Rediriger pour nettoyer l'URL et rafraîchir le formulaire
                    Tools::redirectAdmin(AdminController::$currentIndex.'&configure='.$this->name.'&token='.Tools::getAdminTokenLite('AdminModules').'&id_lm_homeslider_slide='.$id_slide.'&update'.$this->name);
                }
            }
            
            if (Tools::isSubmit('delete_image_2')) {
                if (!empty($slide->image_2)) {
                    @unlink($this->config_images_path . $slide->image_2);
                    $slide->image_2 = '';
                    $slide->update(); // Sauvegarder l'objet pour vider le champ DB
                    $output .= $this->displayConfirmation($this->l('Image 2 deleted successfully.'));
                    // Rediriger pour nettoyer l'URL et rafraîchir le formulaire
                    Tools::redirectAdmin(AdminController::$currentIndex.'&configure='.$this->name.'&token='.Tools::getAdminTokenLite('AdminModules').'&id_lm_homeslider_slide='.$id_slide.'&update'.$this->name);
                }
            }

            if (Tools::isSubmit('delete_image_3')) {
                if (!empty($slide->image_3)) {
                    @unlink($this->config_images_path . $slide->image_3);
                    $slide->image_3 = '';
                    $slide->update(); // Sauvegarder l'objet pour vider le champ DB
                    $output .= $this->displayConfirmation($this->l('Image 3 deleted successfully.'));
                    // Rediriger pour nettoyer l'URL et rafraîchir le formulaire
                    Tools::redirectAdmin(AdminController::$currentIndex.'&configure='.$this->name.'&token='.Tools::getAdminTokenLite('AdminModules').'&id_lm_homeslider_slide='.$id_slide.'&update'.$this->name);
                }
            }
        }

        /**
         * Delete a slide
         */
        if (Tools::isSubmit('delete'.$this->name)) {
            $slide = new Slide($id_slide);

            if (Validate::isLoadedObject($slide)) {
                if (!empty($slide->image_1))
                    @unlink($this->config_images_path . $slide->image_1);

                if (!empty($slide->image_2))
                    @unlink($this->config_images_path . $slide->image_2);

                if (!empty($slide->image_3))
                    @unlink($this->config_images_path . $slide->image_3);

                if ($slide->delete()) {

                    $output .= $this->displayConfirmation($this->l('Slide deleted successfully.'));

                    Tools::redirectAdmin(
                        AdminController::$currentIndex.'&configure='.$this->name.
                        '&token='.Tools::getAdminTokenLite('AdminModules')
                    );
                }
            }
        }

        /**
         * Enable or disable a slide
         */
        if (Tools::isSubmit('statusSlide')) {
            $slide = new Slide($id_slide);

            if (Validate::isLoadedObject($slide)) {

                $slide->active = !$slide->active;

                if ($slide->update()) {
                    $output .= $this->displayConfirmation($this->l('Slide status updated successfully.'));
                } else {
                    $output .= $this->displayError($this->l('An error occurred while updating the status.'));
                }
            }
        }

        /**
         * Move a slide to a new position    
         */
        if (Tools::isSubmit('updatePosition')) {

            $id_slide_to_move = (int)Tools::getValue('id');
            $new_position = (int)Tools::getValue('position');

            $slide_to_move = new Slide($id_slide_to_move);

            if (Validate::isLoadedObject($slide_to_move)) {

                if ($slide_to_move->updatePosition($new_position)) {
                    $output .= $this->displayConfirmation($this->l('Position updated successfully.'));
                } else {
                    $output .= $this->displayError($this->l('An error occurred while updating the position.'));
                }
            }
        }

        /**
         * Save a slide
         */
        if (Tools::isSubmit('submitSlide')) {

            $slide = new Slide($id_slide);

            $slide->id_shop = (int)$this->context->shop->id;
            $slide->url = Tools::getValue('url');
            $slide->active = (int)Tools::getValue('active');
            $slide->position = (int)Tools::getValue('position');
            $slide->background_color = Tools::getValue('background_color');
            $slide->cta_color = Tools::getValue('cta_color');
            $slide->cta_background_color = Tools::getValue('cta_background_color');
            $slide->text_color = Tools::getValue('text_color');
            $slide->date_start = Tools::getValue('date_start');
            $slide->date_end = Tools::getValue('date_end');

            $groups = Tools::getValue('groupBox');
            $groups_selected = [];

            $logger = new FileLogger(0); //0 == debug level, logDebug() won’t work without this.
            $logger->setFilename(_PS_ROOT_DIR_."/log/debug.log");
            $logger->logDebug(Tools::getValue('groupBox'));


            foreach ($groups as $group) {
                $groups_selected[] .= (int)$group;
            }
            
            if (!empty($groups_selected)) {
                $slide->groups_id = json_encode($groups_selected);
                $logger->logDebug($slide->groups_id);
            } else {
                $slide->groups_id = ''; 
            }
            
            // Multi-langue
            foreach (Language::getLanguages(false) as $lang) {
                $id_lang = (int)$lang['id_lang'];
                $slide->title[$id_lang] = Tools::getValue('title_'.$id_lang);
                $slide->cta_text[$id_lang] = Tools::getValue('cta_text_'.$id_lang);
                $slide->description[$id_lang] = Tools::getValue('description_'.$id_lang);
            }

            // Upload images
            $allowed = ['jpg','jpeg','png','gif','webp'];
            $this->handleImageUpload($slide, 'image_1', $allowed);
            $this->handleImageUpload($slide, 'image_2', $allowed);
            $this->handleImageUpload($slide, 'image_3', $allowed);

            if ($slide->id) {
                // UPDATE
                if ($slide->update()) {
                    Tools::redirectAdmin(
                        AdminController::$currentIndex.'&configure='.$this->name.
                        '&token='.Tools::getAdminTokenLite('AdminModules').'&conf=4'
                    );
                } else {
                    $output .= $this->displayError($this->l('An error occurred during slide update.'));
                }

            } else {
                // ADD
                if (!$slide->position) {
                    $slide->position = (int)Db::getInstance()->getValue('
                        SELECT COUNT(*) FROM `'._DB_PREFIX_.'lm_homeslider_slide`
                        WHERE id_shop = '.(int)$this->context->shop->id
                    ) + 1;
                }

                if ($slide->add()) {
                    Tools::redirectAdmin(
                        AdminController::$currentIndex.'&configure='.$this->name.
                        '&token='.Tools::getAdminTokenLite('AdminModules').'&conf=3'
                    );
                } else {
                    $output .= $this->displayError($this->l('An error occurred during slide creation.'));
                }
            }
        }
        return $output;
    }


    /**
     * Upload an image
     */
    protected function handleImageUpload($object, $fieldName, $allowed_types)
    {
        if (isset($_FILES[$fieldName]) && $_FILES[$fieldName]['error'] === UPLOAD_ERR_OK) {
            $file = $_FILES[$fieldName];
            $ext = pathinfo($file['name'], PATHINFO_EXTENSION);

            if (in_array(strtolower($ext), $allowed_types)) {
                $new_filename = uniqid() . '.' . $ext;
                $destination = $this->config_images_path . $new_filename;

                if (move_uploaded_file($file['tmp_name'], $destination)) {
                    if (!empty($object->{$fieldName})) {
                        @unlink($this->config_images_path . $object->{$fieldName});
                    }
                    $object->{$fieldName} = $new_filename;
                    return true;
                }
            }
        }
        
        if (Tools::isSubmit('delete_'. $fieldName)) {
            @unlink($this->config_images_path . $object->{$fieldName});
            $object->{$fieldName} = '';
        }

        return false;
    }

    /**
     * Generate the "List of slides" view (Grid)
     */
    protected function renderList() {
        $fields_list = [
            'id_lm_homeslider_slide' => [
                'title' => $this->l('ID'),
                'align' => 'center',
                'class' => 'fixed-width-xs',
            ],
            'image_1' => [
                'title' => $this->l('Image (Desktop)'),
                'align' => 'center',
                'orderby' => false,
                'search' => false,
                'callback' => 'displayImage', // Utiliser une fonction de rappel pour l'affichage
                'callback_object' => $this,
            ],
            'title' => [
                'title' => $this->l('Title'),
                'lang' => true,
                'orderby' => false,
            ],
            'url' => [
                'title' => $this->l('URL'),
                'orderby' => false,
            ],
            'active' => [
                'title' => $this->l('Status'),
                'active' => 'status',
                'type' => 'bool',
                'class' => 'fixed-width-sm',
                'align' => 'center',
                'orderby' => false,
            ],
            'position' => [
                'title' => $this->l('Position'),
                'filter_key' => 'a!position',
                'align' => 'center',
                'class' => 'fixed-width-md',
                'position' => 'position',
            ],
        ];

        $helper = new HelperList();
        $helper->shopLinkType = '';
        $helper->simple_header = false;
        $helper->identifier = 'id_lm_homeslider_slide';
        $helper->actions = ['edit', 'delete'];
        $helper->show_toolbar = true;
        $helper->title = $this->l('Home Slider Configuration');
        $helper->table = $this->name;
        $slides_content = Slide::getAllSlides($this->context->language->id);
        $helper->listTotal = count($slides_content);
        $helper->token = Tools::getAdminTokenLite('AdminModules');
        $helper->currentIndex = AdminController::$currentIndex.'&configure='.$this->name;
        $helper->orderBy = 'position';
        $helper->orderWay = 'ASC';
        $helper->toolbar_btn['new'] = [
            'href' => AdminController::$currentIndex.'&configure='.$this->name.'&addSlide=1&token='.$helper->token,
            'desc' => $this->l('Add a new slide'),
        ];
        
        $content = $slides_content;

        return $helper->generateList($content, $fields_list);
    }

    /**
     * Display an image in the BO list
     */
    public function displayImage($image_name, $row) {
        if (empty($image_name)) {
            return $this->l('No image');
        }
        
        $image_path = $this->_path . 'views/img/' . $image_name;
        
        return '<img src="'.$image_path.'" alt="'.$row['title'].'" style="width: 100px; height: auto;">';
    }

    /**
     * Generate the "Add/Edit slide" view (Form)
     */
    protected function renderAddForm() {
        $id_slide = (int)Tools::getValue('id_lm_homeslider_slide');
        $slide = new Slide($id_slide);
        $languages = Language::getLanguages(false); // Récupère toutes les langues
        $default_lang = (int)Configuration::get('PS_LANG_DEFAULT');

        foreach ($languages as &$lang) {
          if ($lang['id_lang'] == $default_lang) {
            $lang['is_default'] = 1;
          } else {
            $lang['is_default'] = 0;
          }
        }

        $fields_form = [
            'legend' => [
                'title' => $id_slide ? $this->l('Edit Slide') : $this->l('Add New Slide'),
                'icon' => 'icon-picture',
            ],
            'input' => [
                // ID (caché)
                ['type' => 'hidden', 'name' => 'id_lm_homeslider_slide'],
                [
                  'type' => 'text',
                  'label' => $this->l('Position'),
                  'name' => 'position',
                  'class' => 'fixed-width-xs',
                  'required' => true,
                  'desc' => $this->l('The slide order. A smaller number means higher priority.'),
                  'validation' => 'isUnsignedInt',
                ],
                [
                    'type' => 'text',
                    'label' => $this->l('Title'),
                    'name' => 'title',
                    'lang' => true,
                    'required' => true,
                    'desc' => $this->l('Title displayed on the slide.'),
                ],
                [
                    'type' => 'text',
                    'label' => $this->l('Description'),
                    'name' => 'description',
                    'lang' => true,
                    'required' => true,
                    'desc' => $this->l('Description displayed on the slide.'),
                ],
                [
                  'type' => 'color',
                  'label' => $this->l('Text Color'),
                  'name' => 'text_color',
                  'desc' => $this->l('Optional text color (e.g., #FFFFFF).'),
                  'validation' => 'isColor', // Validation standard pour le code hexadécimal
                ],
                [
                  'type' => 'color',
                  'label' => $this->l('Background Color'),
                  'name' => 'background_color',
                  'desc' => $this->l('Optional background color for the central column (e.g., #FFFFFF).'),
                  'validation' => 'isColor', // Validation standard pour le code hexadécimal
                ],
                [
                    'type' => 'text',
                    'label' => $this->l('CTA Button Text'),
                    'name' => 'cta_text',
                    'lang' => true,
                    'desc' => $this->l('Text for the Call-to-Action button.'),
                ],
                [
                  'type' => 'color',
                  'label' => $this->l('Call to Action Button Color'),
                  'name' => 'cta_color',
                  'desc' => $this->l('Optional text color for the cta button (e.g., #FFFFFF).'),
                  'validation' => 'isColor', // Validation standard pour le code hexadécimal
                ],
                [
                  'type' => 'color',
                  'label' => $this->l('Call to Action background color'),
                  'name' => 'cta_background_color',
                  'desc' => $this->l('Optional background color for the cta button (e.g., #FFFFFF).'),
                  'validation' => 'isColor', // Validation standard pour le code hexadécimal
                ],
                [
                    'type' => 'text',
                    'label' => $this->l('Target URL'),
                    'name' => 'url',
                    'required' => true,
                    'desc' => $this->l('Full URL where the slide links (e.g., http://my-shop.com/category).'),
                ],
                [
                    'type' => 'datetime', // Type de champ pour la date et l'heure
                    'label' => $this->l('Start Date'),
                    'name' => 'date_start',
                    'desc' => $this->l('Optional: Slide will not be visible before this date.'),
                    'validation' => 'isDate',
                ],
                [
                    'type' => 'datetime',
                    'label' => $this->l('End Date'),
                    'name' => 'date_end',
                    'desc' => $this->l('Optional: Slide will not be visible after this date.'),
                    'validation' => 'isDate',
                ],
                [
                    'type' => 'group', // Pour les groupes clients (liste à choix multiples)
                    'label' => $this->l('Customer Groups'),
                    'name' => 'groupBox', // Le nom du champ doit correspondre à la variable de l'objet (Slide::$groups_id)
                    'desc' => $this->l('If no group is selected, the slide is visible to all customers.'),
                    'values' => Group::getGroups($this->context->language->id), // Récupère tous les groupes
                    'required' => true,
                    // 'class' => 'toggable_group_access', // Classe utilisée par HelperForm pour ce type de champ
                    // 'validation' => 'isJson', // Valide que la valeur sera enregistrée comme JSON (ou sérialisée)
                ],
                [
                    'type' => 'switch',
                    'label' => $this->l('Active'),
                    'name' => 'active',
                    'is_bool' => true,
                    'values' => [
                        ['id' => 'active_on', 'value' => 1, 'label' => $this->l('Yes')],
                        ['id' => 'active_off', 'value' => 0, 'label' => $this->l('No')],
                    ],
                ],
                [
                    'type' => 'file',
                    'label' => $this->l('Left Image (Optional)'),
                    'name' => 'image_1',
                    'desc' => $this->l('Optional first image'),
                    'display_image' => true,
                    'image' => $slide->image_1 ? '<img src="'.$this->_path.'views/img/'.$slide->image_1.'" style="width: 200px;" /><br/>' : '',
                    'delete_url' => $id_slide ? AdminController::$currentIndex.'&configure='.$this->name.'&token='.Tools::getAdminTokenLite('AdminModules').'&id_lm_homeslider_slide='.$id_slide.'&delete_image_1=1' : '',
                ],
                [
                    'type' => 'file',
                    'label' => $this->l('Middle Image (Optional)'),
                    'name' => 'image_2',
                    'desc' => $this->l('Optional second image'),
                    'display_image' => true,
                    'image' => $slide->image_2 ? '<img src="'.$this->_path.'views/img/'.$slide->image_2.'" style="width: 200px;" /><br/>' : '',
                    'delete_url' => $id_slide ? AdminController::$currentIndex.'&configure='.$this->name.'&token='.Tools::getAdminTokenLite('AdminModules').'&id_lm_homeslider_slide='.$id_slide.'&delete_image_2=1' : '',
                ],
                [
                    'type' => 'file',
                    'label' => $this->l('Right Image (Optional)'),
                    'name' => 'image_3',
                    'desc' => $this->l('Optional third image'),
                    'display_image' => true,
                    'image' => $slide->image_3 ? '<img src="'.$this->_path.'views/img/'.$slide->image_3.'" style="width: 200px;" /><br/>' : '',
                    'delete_url' => $id_slide ? AdminController::$currentIndex.'&configure='.$this->name.'&token='.Tools::getAdminTokenLite('AdminModules').'&id_lm_homeslider_slide='.$id_slide.'&delete_image_3=1' : '',
                ],
            ],
            'submit' => [
                'title' => $this->l('Save'),
            ],
            'buttons' => [
                'cancelBlock' => [
                    'title' => $this->l('Cancel'),
                    'href' => AdminController::$currentIndex.'&configure='.$this->name.'&token='.Tools::getAdminTokenLite('AdminModules'),
                    'icon' => 'process-icon-cancel',
                ],
            ],
        ];
        
        $helper = new HelperForm();
        $helper->module = $this;
        $helper->name_container = $this->name;
        $helper->identifier = 'id_lm_homeslider_slide';
        $helper->token = Tools::getAdminTokenLite('AdminModules');
        $helper->currentIndex = AdminController::$currentIndex.'&configure='.$this->name;
        $helper->default_form_language = $default_lang;
        $helper->allow_employee_form_lang = Configuration::get('PS_BO_ALLOW_EMPLOYEE_FORM_LANG', 0);
        $helper->tpl_vars = ['fields_value' => $this->getFormValues($slide, $languages), 'languages' => $languages, 'id_language' => $default_lang];
        $helper->submit_action = 'submitSlide';

        return $helper->generateForm([['form' => $fields_form]]);
    }

    /**
     * Prépare les valeurs à insérer dans le formulaire
     */
    protected function getFormValues($slide, $languages) {
        $fields_value = [];
        
        $fields_value['id_lm_homeslider_slide'] = (int)$slide->id;
        $fields_value['url'] = $slide->url;
        $fields_value['active'] = $slide->active;
        $fields_value['image_1'] = $slide->image_1;
        $fields_value['image_2'] = $slide->image_2;
        $fields_value['image_3'] = $slide->image_3;
        $fields_value['position'] = isset($slide->position) ? $slide->position : 0;
        $fields_value['background_color'] = $slide->background_color;
        $fields_value['cta_color'] = $slide->cta_color;
        $fields_value['cta_background_color'] = $slide->cta_background_color;
        $fields_value['text_color'] = $slide->text_color;

        $fields_value['title'] = [];
        $fields_value['description'] = [];
        $fields_value['cta_text'] = [];

        $fields_value['date_start'] = $slide->date_start;
        $fields_value['date_end'] = $slide->date_end;

        $groups = Group::getGroups($this->context->language->id);

        foreach ($groups as $group) {
            $fields_value['groupBox_'.$group['id_group']] = 0;
        }
        
        if (!empty($slide->groups_id)) {
            $groups_array = json_decode($slide->groups_id, true);
            
            if (is_array($groups_array)) {
                foreach ($groups_array as $id_group_selected) {
                    $fields_value['groupBox_'.$id_group_selected] = 1;
                }
            }
        }
        foreach ($languages as $lang) {
            $fields_value['title'][$lang['id_lang']] = isset($slide->title[$lang['id_lang']]) ? $slide->title[$lang['id_lang']] : '';
            $fields_value['description'][$lang['id_lang']] = isset($slide->description[$lang['id_lang']]) ? $slide->description[$lang['id_lang']] : '';
            $fields_value['cta_text'][$lang['id_lang']] = isset($slide->cta_text[$lang['id_lang']]) ? $slide->cta_text[$lang['id_lang']] : '';
        }

        return $fields_value;
    }
}
