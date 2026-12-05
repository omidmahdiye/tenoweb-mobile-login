<?php
/** Shared policy for settings, public endpoints and generated account addresses. */
defined('ABSPATH') || exit;
final class Teno_Login_Flow {
    public static function defaults() {
        return array('mobile_login'=>1,'mobile_signup'=>1,'signup_name'=>'required','mobile_password'=>'optional','email_confirmation'=>1,'password_recovery'=>1,'remember_login'=>1,'remember_mobile'=>1,'otp_autosubmit'=>1,'generated_email'=>0,'generated_email_pattern'=>'{mobile}@{domain}');
    }
    public static function booleans() {
        return array('mobile_login','mobile_signup','email_confirmation','password_recovery','remember_login','remember_mobile','otp_autosubmit','generated_email');
    }
    public static function enums() {
        return array('signup_name'=>array('required','optional','hidden'),'mobile_password'=>array('optional','required','disabled'));
    }
    public static function settings() {
        return array_merge(self::defaults(),array('password_login'=>1,'password_signup'=>0),get_option('tenoweb_mobile_settings',array()));
    }
    public static function valid_pattern($pattern) {
        if(!is_string($pattern) || strlen($pattern)>254 || preg_match('/[\s\r\n]/',$pattern)) return false;
        $parts=explode('@',$pattern);
        if(count($parts)!==2 || (strpos($parts[0],'{mobile}')===false && strpos($parts[0],'{random}')===false)) return false;
        $sample=strtr($pattern,array('{mobile}'=>'09123456789','{domain}'=>'example.com','{random}'=>'a1b2c3d4e5f6'));
        return strpos($sample,'{')===false && strpos($sample,'}')===false && (bool)filter_var($sample,FILTER_VALIDATE_EMAIL);
    }
    public static function validate($s) {
        if(empty($s['mobile_login']) && empty($s['password_login'])) return 'حداقل یک روش ورود را فعال کنید.';
        foreach(self::enums() as $key=>$values) if(!in_array($s[$key]??null,$values,true)) return 'گزینه ثبت‌نام معتبر نیست.';
        if(!self::valid_pattern($s['generated_email_pattern']??null)) return 'الگوی ایمیل معتبر نیست. از {mobile}@{domain} استفاده کنید.';
        return '';
    }
    public static function domain() {
        $host=strtolower((string)parse_url(home_url('/'),PHP_URL_HOST));
        $host=preg_replace('/^www\./','',$host);
        if(function_exists('idn_to_ascii')) $host=idn_to_ascii($host,0,INTL_IDNA_VARIANT_UTS46) ?: $host;
        return $host;
    }
    public static function generated_address($phone,$s) {
        if(empty($s['generated_email'])) return '';
        $pattern=$s['generated_email_pattern']??self::defaults()['generated_email_pattern'];
        if(!self::valid_pattern($pattern)) return new WP_Error('pattern','الگوی ایمیل سایت معتبر نیست. با پشتیبانی تماس بگیرید.');
        $base=strtr($pattern,array('{mobile}'=>$phone,'{domain}'=>self::domain(),'{random}'=>bin2hex(random_bytes(6))));
        if(!is_email($base)) return new WP_Error('domain','دامنه ایمیل سایت معتبر نیست. با پشتیبانی تماس بگیرید.');
        $candidate=$base;
        for($i=0;$i<5;$i++) {
            if(!email_exists($candidate)) return $candidate;
            list($local,$domain)=explode('@',$base,2);
            $length=min(51,240-strlen($domain));
            if($length<1) break;
            $candidate=substr($local,0,$length).'+'.bin2hex(random_bytes(6)).'@'.$domain;
            if(!is_email($candidate)) break;
        }
        return new WP_Error('collision','ایجاد ایمیل حساب انجام نشد. دوباره تلاش کنید.');
    }
    public static function generated_user($user) {
        if(!$user instanceof WP_User || empty($user->user_email)) return false;
        $marker=get_user_meta($user->ID,'teno_generated_email',true);
        return is_string($marker) && $marker!=='' && strcasecmp($marker,$user->user_email)===0;
    }
    private static function addresses($list) {
        $result=array();
        foreach((array)$list as $item) if(is_string($item)) foreach(str_getcsv($item,',','"','\\') as $address) if(trim($address)!=='') $result[]=trim($address);
        return $result;
    }
    private static function placeholder($address) {
        if(preg_match('/<([^<>]+)>/',$address,$match)) $address=$match[1];
        $email=trim($address);
        return is_email($email) && self::generated_user(get_user_by('email',$email));
    }
    /** Keep real recipients, including administrators, while stripping placeholder recipients. */
    public static function mail($atts) {
        $original=self::addresses($atts['to']??array());
        $filtered=array_values(array_filter($original,function($address){return !self::placeholder($address);}));
        if(count($filtered)!==count($original)) $atts['to']=$filtered;
        $headers=is_array($atts['headers']??null) ? $atts['headers'] : preg_split('/\r?\n/',(string)($atts['headers']??''));
        $original_headers=$headers;
        foreach($headers as $index=>$line) if(preg_match('/^\s*(Cc|Bcc):\s*(.*)$/i',$line,$match)) {
            $original_recipients=self::addresses($match[2]);
            $keep=array_filter($original_recipients,function($address){return !self::placeholder($address);});
            if(count($keep)===count($original_recipients)) continue;
            if($keep) $headers[$index]=$match[1].': '.implode(', ',$keep); else unset($headers[$index]);
        }
        if($original_headers!==$headers) $atts['headers']=array_values($headers);
        return $atts;
    }
    public static function pre_mail($pre,$atts) {
        $addresses=self::addresses($atts['to']??array());
        foreach(is_array($atts['headers']??null) ? $atts['headers'] : preg_split('/\r?\n/',(string)($atts['headers']??'')) as $line) if(preg_match('/^\s*(Cc|Bcc):\s*(.*)$/i',$line,$match)) $addresses=array_merge($addresses,self::addresses($match[2]));
        if(!$addresses) return false;
        foreach($addresses as $address) if(self::placeholder($address)) return false;
        return $pre;
    }
}
