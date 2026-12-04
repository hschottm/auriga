<?php

/**
 * Table tl_adventure
 */
$GLOBALS['TL_DCA']['tl_adventure'] = array
(

	// Config
	'config' => array
	(
		'dataContainer'               => 'Table',
		'ctable'                      => array('tl_broadcast'),
		'switchToEdit'                => true,
		'enableVersioning'            => true
	),

	// List
	'list' => array
	(
		'sorting' => array
		(
			'mode'                    => 2,
			'fields'                  => array('title','firstbroadcast'),
			'flag'                    => 11,
			'panelLayout'             => 'filter;sort,search,limit'
		),
		'label' => array
		(
			'fields'                  => array('title'),
			'format'                  => '%s',
			'label_callback'          => array('tl_adventure', 'addIcon')
		),
		'global_operations' => array
		(
			'all' => array
			(
				'label'               => &$GLOBALS['TL_LANG']['MSC']['all'],
				'href'                => 'act=select',
				'class'               => 'header_edit_all',
			)
		),
		'operations' => array
		(
			'edit' => array
			(
				'label'               => &$GLOBALS['TL_LANG']['tl_adventure']['edit'],
				'href'                => 'act=edit',
				'icon'                => 'edit.svg'
			),
            'broadcasts' => [
                'label' => &$GLOBALS['TL_LANG']['tl_adventure']['broadcasts'],
                'href' => 'table=tl_broadcast',
                'icon' => 'children.svg',
            ],
			'copy' => array
			(
				'label'               => &$GLOBALS['TL_LANG']['tl_adventure']['copy'],
				'href'                => 'act=copy',
				'icon'                => 'copy.svg'
			),
			'delete' => array
			(
				'label'               => &$GLOBALS['TL_LANG']['tl_adventure']['delete'],
				'href'                => 'act=delete',
				'icon'                => 'delete.svg',
			),
			'show' => array
			(
				'label'               => &$GLOBALS['TL_LANG']['tl_adventure']['show'],
				'href'                => 'act=show',
				'icon'                => 'show.svg'
			)
		)
	),

	// Palettes
	'palettes' => array
	(
		'default'                     => '{title_legend},numbering,title,firstbroadcast,lastbroadcast,alias,description;{illustration_legend},illustration,illustrationAlt,illustrationFocus',
	),

	// Fields
	'fields' => array
	(
        'illustration' => [
            'label' => &$GLOBALS['TL_LANG']['tl_adventure']['illustration'],
            'inputType' => 'fileTree',
            'eval' => ['filesOnly' => true, 'fieldType' => 'radio', 'extensions' => 'jpg,jpeg,png,webp', 'tl_class' => 'clr'],
            'sql' => 'binary(16) NULL',
        ],
        'illustrationAlt' => [
            'label' => &$GLOBALS['TL_LANG']['tl_adventure']['illustrationAlt'],
            'inputType' => 'text',
            'eval' => ['maxlength' => 255, 'tl_class' => 'long'],
        ],
        'illustrationFocus' => [
            'label' => &$GLOBALS['TL_LANG']['tl_adventure']['illustrationFocus'],
            'inputType' => 'select',
            'options' => ['center', 'left', 'right'],
            'reference' => &$GLOBALS['TL_LANG']['tl_adventure']['illustrationFocusOptions'],
            'default' => 'center',
            'eval' => ['tl_class' => 'w50'],
        ],
		'title' => array
		(
			'label'                   => &$GLOBALS['TL_LANG']['tl_adventure']['title'],
			'exclude'                 => true,
			'search'                  => true,
			'sorting'                 => true,
			'flag'                    => 1,
			'inputType'               => 'text',
			'eval'                    => array('mandatory'=>true, 'maxlength'=>255, 'tl_class'=>'w50')
		),
		'description' => array
		(
			'label'                   => &$GLOBALS['TL_LANG']['tl_adventure']['description'],
			'search'                  => true,
			'inputType'               => 'textarea',
			'eval'                    => array('allowHtml'=>true, 'style'=>'height:80px;','tl_class'=>'clr')
		),
		'alias' => array
		(
			'label'                   => &$GLOBALS['TL_LANG']['tl_adventure']['alias'],
			'search'                  => true,
			'inputType'               => 'text',
			'eval'                    => array('maxlength' => 32, 'rgxp'=>'alnum', 'doNotCopy'=>true, 'spaceToUnderscore'=>true, 'maxlength'=>128, 'tl_class'=>'w50'),
			'save_callback' => array
			(
				array('tl_adventure', 'generateAlias')
			)
		),
		'numbering' => array
		(
			'label'                   => &$GLOBALS['TL_LANG']['tl_adventure']['numbering'],
			'search'                  => true,
			'inputType'               => 'text',
			'eval'                    => array('maxlength'=>5, 'tl_class'=>'w50')
		),
		'firstbroadcast' => array
		(
			'label'                   => &$GLOBALS['TL_LANG']['tl_adventure']['firstbroadcast'],
			'exclude'                 => true,
			'search'                  => true,
			'sorting'                 => true,
			'flag'                    => 10,
			'inputType'               => 'text',
			'eval'                    => array('mandatory'=>false, 'rgxp'=>'date', 'datepicker'=>true, 'tl_class'=>'w50 wizard')
		),
		'lastbroadcast' => array
		(
			'label'                   => &$GLOBALS['TL_LANG']['tl_adventure']['lastbroadcast'],
			'exclude'                 => true,
			'search'                  => true,
			'inputType'               => 'text',
			'eval'                    => array('mandatory'=>false, 'rgxp'=>'date', 'datepicker'=>true, 'tl_class'=>'w50 wizard')
		),
	)
);

/**
 * Class tl_adventure
 *
 * Provide miscellaneous methods that are used by the data configuration array.
 * @copyright  Helmut Schottmüller 2009
 * @author     Helmut Schottmüller <typolight@aurealis.de>
 * @package    Controller
 */
class tl_adventure extends \Contao\Backend
{
	/**
	 * Load database object
	 */
	public function __construct()
	{
		parent::__construct();
	}

	/**
	 * Autogenerate an adventure alias if it has not been set yet
	 * @param mixed
	 * @param object
	 * @return string
	 */
	public function generateAlias($varValue, \Contao\DataContainer $dc)
	{
		$autoAlias = false;

		// Generate alias if there is none
		if (!strlen($varValue))
		{
			$objTitle = $this->Database->prepare("SELECT title FROM tl_adventure WHERE id=?")
									   ->limit(1)
									   ->execute($dc->id);

			$autoAlias = true;
			$varValue = \Contao\StringUtil::standardize($objTitle->title);
		}

		$objAlias = $this->Database->prepare("SELECT id FROM tl_adventure WHERE id=? OR alias=?")
								   ->execute($dc->id, $varValue);

		// Check whether the page alias exists
		if ($objAlias->numRows > 1)
		{
			if (!$autoAlias)
			{
				throw new Exception(sprintf($GLOBALS['TL_LANG']['ERR']['aliasExists'], $varValue));
			}

			$varValue .= '.' . $dc->id;
		}

		return $varValue;
	}

	/**
	 * Add an image to each record
	 * @param array
	 * @param string
	 * @return string
	 */
	public function addIcon($row, $label)
	{
		return sprintf('<div class="list_icon" style="background-image:url(\'bundles/hschottmauriga/images/adventure.png\');">%s</div>', $label);
	}
	
}

\Hschottm\AurigaBundle\DatabaseSchema::apply('tl_adventure');
