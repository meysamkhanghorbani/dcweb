<?php
/**
 * Kit "آغاز" (Aghaz): soft-UI kit. Raised, inset and pressed layers, deep-teal accents on warm sand.
 * Returned array is the kit contract; see inc/kits.php.
 */
defined( 'ABSPATH' ) || exit;

return array(
	'id'          => 'aghaz',
	'name'        => 'آغاز',
	'name_en'     => 'Aghaz',
	'version'     => '1.0.0',
	'description' => 'کیت پیش‌فرض دکورچی: لایه‌های نرم (پایه، برجسته، فرورفته، فشرده)، دکمه‌ها، فرم‌ها، ناوبری، نمایش داده و بازخورد، با رنگ سبز-آبی عمیق روی زمینه شنی.',
	'components'  => array( 'پایه‌ها (لایه، ارتفاع، خط، گوشه، آیکن)', 'دکمه‌ها', 'فیلد متن', 'چک‌باکس و رادیو و سوییچ', 'اسلایدر مقدار', 'تب، مسیر صفحه، صفحه‌بندی، مراحل', 'کارت، فهرست، نشان، آواتار، راهنما، سرستون جدول', 'مودال، اعلان، بنر، نوار پیشرفت، چرخنده، اسکلت، حالت خالی', 'کاروسل محصول و اسلایدر تصویری' ),
	'tokens'      => array(
		'preset'  => array(
			'label'   => 'پالت آماده',
			'type'    => 'select',
			'default' => 'sand',
			'options' => array( 'sand' => 'شنی (پیش‌فرض)', 'ocean' => 'اقیانوس', 'stone' => 'سنگ خاکستری' ),
		),
		'base'    => array( 'label' => 'رنگ زمینه', 'type' => 'color', 'default' => '#EEE6D9' ),
		'primary' => array( 'label' => 'رنگ اصلی', 'type' => 'color', 'default' => '#0B5561' ),
		'accent'  => array( 'label' => 'رنگ تأکیدی', 'type' => 'color', 'default' => '#5FD4B8' ),
		'ink'     => array( 'label' => 'رنگ متن', 'type' => 'color', 'default' => '#1E2B2D' ),
		'radius'  => array(
			'label'   => 'گردی گوشه‌ها',
			'type'    => 'select',
			'default' => 'default',
			'options' => array( 'sharp' => 'تیز', 'default' => 'استاندارد (۴/۸/۱۲/۱۶/۲۴)', 'soft' => 'نرم' ),
		),
		'depth'   => array(
			'label'   => 'عمق سایه‌ها',
			'type'    => 'select',
			'default' => 'normal',
			'options' => array( 'flat' => 'کم', 'normal' => 'معمولی', 'deep' => 'زیاد' ),
		),
		'density' => array(
			'label'   => 'فشردگی فاصله‌ها',
			'type'    => 'select',
			'default' => 'normal',
			'options' => array( 'compact' => 'فشرده', 'normal' => 'معمولی', 'relaxed' => 'گشاد' ),
		),
	),
	'presets'     => array(
		'sand'  => array(
			'label'  => 'شنی',
			'values' => array( 'base' => '#EEE6D9', 'primary' => '#0B5561', 'accent' => '#5FD4B8', 'ink' => '#1E2B2D' ),
		),
		'ocean' => array(
			'label'  => 'اقیانوس',
			'values' => array( 'base' => '#E6F0EF', 'primary' => '#0B6E7A', 'accent' => '#5FD4B8', 'ink' => '#062A33' ),
		),
		'stone' => array(
			'label'  => 'سنگ خاکستری',
			'values' => array( 'base' => '#E8E9E7', 'primary' => '#2F5D62', 'accent' => '#8FD3C0', 'ink' => '#1F2A2C' ),
		),
	),
);
