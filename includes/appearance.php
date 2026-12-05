<?php
defined('ABSPATH') || exit;
final class Teno_Login_Appearance {
    public static function presets() {
        return array(
            'teno-light'=>array('label'=>'تنو روشن','accent'=>'#006fdd','ink'=>'#171719','muted'=>'#65656f','surface'=>'#ffffff','border'=>'#dedee5','radius'=>16),
            'teno-dark'=>array('label'=>'تنو تیره','accent'=>'#086bdb','ink'=>'#f7f7f8','muted'=>'#b0b0bb','surface'=>'#161618','border'=>'#36363b','radius'=>16),
            'blue'=>array('label'=>'آبی روشن','accent'=>'#315ae8','ink'=>'#152c4b','muted'=>'#61718a','surface'=>'#ffffff','border'=>'#dce4ef'),
            'jade'=>array('label'=>'سبز یشمی','accent'=>'#087f5b','ink'=>'#163c32','muted'=>'#526f65','surface'=>'#ffffff','border'=>'#cee1d9'),
            'graphite'=>array('label'=>'خاکستری مینیمال','accent'=>'#334155','ink'=>'#1e293b','muted'=>'#64748b','surface'=>'#ffffff','border'=>'#d8dee8'),
            'plum'=>array('label'=>'بنفش','accent'=>'#7537b8','ink'=>'#342043','muted'=>'#74647f','surface'=>'#ffffff','border'=>'#e2d7ec')
        );
    }
    public static function defaults() {
        return array('appearance_theme'=>'blue','color_accent'=>'#315ae8','color_ink'=>'#152c4b','color_muted'=>'#61718a','color_surface'=>'#ffffff','color_border'=>'#dce4ef','form_radius'=>20,'form_width'=>460,'form_font'=>'vazirmatn','form_shadow'=>1,'logo_id'=>0);
    }
    public static function clean($input) {
        $out=self::defaults();
        foreach(array('accent','ink','muted','surface','border') as $key) {
            $value=$input['color_'.$key]??$out['color_'.$key];
            if(is_string($value) && preg_match('/^#[a-f0-9]{6}$/iD',$value)) $out['color_'.$key]=strtolower($value);
        }
        $out['appearance_theme']=in_array($input['appearance_theme']??'',array_merge(array_keys(self::presets()),array('custom')),true) ? $input['appearance_theme'] : 'custom';
        $out['form_radius']=max(0,min(28,(int)($input['form_radius']??20)));
        $out['form_width']=max(320,min(560,(int)($input['form_width']??460)));
        $out['form_font']=($input['form_font']??'')==='system' ? 'system' : 'vazirmatn';
        $out['form_shadow']=isset($input['form_shadow']) ? (int)!empty($input['form_shadow']) : 1;
        $id=(int)($input['logo_id']??0);
        $out['logo_id']=$id && wp_attachment_is_image($id) ? $id : 0;
        return $out;
    }
    public static function style() {
        $s=self::clean(get_option(Tenoweb_Mobile_Login::OPTION,array()));$css='';
        foreach(array('accent','ink','muted','surface','border') as $key) $css.='--tenoweb-login-'.$key.':'.$s['color_'.$key].';';
        $rgb=sscanf($s['color_surface'],'#%02x%02x%02x');
        $dark=(0.2126*$rgb[0]+0.7152*$rgb[1]+0.0722*$rgb[2])<128;
        $css.='--tenoweb-login-scheme:'.($dark ? 'dark' : 'light').';--tenoweb-login-page:'.($dark ? '#0b0b0d' : '#fafafa').';';
        $css.='--tenoweb-login-link:'.($dark ? 'color-mix(in srgb, '.$s['color_accent'].' 65%, white)' : $s['color_accent']).';';
        $css.='--tenoweb-login-error:'.($dark ? '#ff9baa' : '#b42336').';';
        $css.='--tenoweb-login-radius:'.$s['form_radius'].'px;--tenoweb-login-width:'.$s['form_width'].'px;';
        $css.='--tenoweb-login-font:'.($s['form_font']==='system' ? 'Tahoma,Arial,sans-serif' : 'TenowebLogin,Tahoma,sans-serif').';';
        $css.='--tenoweb-login-shadow:'.($s['form_shadow'] ? '0 12px 40px rgb(21 44 75 / 5%)' : 'none').';';
        return $css;
    }
    public static function logo() {
        $s=get_option(Tenoweb_Mobile_Login::OPTION,array());$id=(int)($s['logo_id']??0);
        return $id && wp_attachment_is_image($id) ? wp_get_attachment_image($id,'medium',false,array('class'=>'teno-login-logo','alt'=>get_bloginfo('name'),'loading'=>'eager')) : '';
    }
    public static function panel($s) {
        Tenoweb_Mobile_Admin_UI::panel('appearance','ظاهر فرم ورود','یک طرح آماده انتخاب کنید یا رنگ‌ها و ابعاد را با هویت سایت هماهنگ کنید.');
        echo '<div class="tw-theme-presets" role="group" aria-label="طرح‌های آماده">';
        foreach(self::presets() as $key=>$preset) echo '<button type="button" class="tw-theme-preset" data-theme="'.esc_attr($key).'" aria-pressed="'.($s['appearance_theme']===$key ? 'true' : 'false').'" style="--preset:'.esc_attr($preset['accent']).'"><span aria-hidden="true"></span>'.esc_html($preset['label']).'</button>';
        echo '</div><div class="tw-split"><div class="tw-surface"><input type="hidden" name="tenoweb_mobile_settings[appearance_theme]" value="'.esc_attr($s['appearance_theme']).'"><div class="tw-fields tw-fields--two">';
        foreach(array('accent'=>'رنگ اصلی و دکمه','ink'=>'رنگ متن اصلی','muted'=>'رنگ متن راهنما','surface'=>'پس‌زمینه فرم','border'=>'رنگ کادر') as $key=>$label) echo '<div class="tw-field"><label for="tw-color-'.$key.'">'.$label.'</label><input id="tw-color-'.$key.'" data-appearance="color_'.$key.'" type="color" name="tenoweb_mobile_settings[color_'.$key.']" value="'.esc_attr($s['color_'.$key]).'"></div>';
        foreach(array('form_radius'=>array('گردی گوشه‌ها (px)',0,28),'form_width'=>array('حداکثر عرض (px)',320,560)) as $key=>$field) echo '<div class="tw-field"><label for="tw-'.$key.'">'.$field[0].'</label><input id="tw-'.$key.'" data-appearance="'.$key.'" name="tenoweb_mobile_settings['.$key.']" type="number" lang="en" min="'.$field[1].'" max="'.$field[2].'" value="'.(int)$s[$key].'" required></div>';
        echo '<div class="tw-field"><label for="tw-font">قلم فرم</label><select id="tw-font" data-appearance="form_font" name="tenoweb_mobile_settings[form_font]"><option value="vazirmatn" '.selected($s['form_font'],'vazirmatn',false).'>وزیرمتن (محلی)</option><option value="system" '.selected($s['form_font'],'system',false).'>قلم سیستم</option></select></div><div class="tw-field"><label for="tw-shadow">سایه فرم</label><select id="tw-shadow" data-appearance="form_shadow" name="tenoweb_mobile_settings[form_shadow]"><option value="1" '.selected($s['form_shadow'],1,false).'>سایه ملایم</option><option value="0" '.selected($s['form_shadow'],0,false).'>بدون سایه</option></select></div></div>';
        echo '<div class="tw-field"><label>نشان سایت</label><input type="hidden" name="tenoweb_mobile_settings[logo_id]" value="'.(int)$s['logo_id'].'"><div class="tw-actions"><button type="button" class="tw-button tw-button--secondary" data-select-logo>انتخاب تصویر</button><button type="button" class="tw-button tw-button--quiet" data-remove-logo>حذف نشان</button></div><p class="tw-help">تصویر از کتابخانه رسانه همین سایت انتخاب می‌شود. بدون تصویر، نماد پیش‌فرض نمایش داده می‌شود.</p></div><p class="tw-help" data-contrast role="status"></p></div>';
        echo '<aside class="tw-surface"><p class="tw-help">پیش‌نمایش زنده؛ هیچ پیامکی ارسال نمی‌شود.</p><div class="tw-login-preview" data-login-preview dir="rtl"><div data-preview-logo>'.self::logo().'</div><h3>ورود یا ثبت‌نام</h3><p>با تایید شماره، حساب جدید ساخته می‌شود.</p><strong>شماره موبایل</strong><div class="tw-preview-input" dir="ltr">09123456789</div><span class="tw-preview-action">دریافت کد تایید</span><p>ورود با رمز عبور</p></div><p class="tw-help">رنگ‌ها، قلم و نشان در فرم رمز، بازیابی و ثبت‌نام هم استفاده می‌شوند. عرض در موبایل به فضای موجود محدود می‌شود.</p></aside></div></section>';
    }
}
