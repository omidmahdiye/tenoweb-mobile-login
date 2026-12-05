<?php
defined('ABSPATH') || exit;
final class Tenoweb_OTP_Admin_View {
    public static function events() {
        return array('sent'=>'ارسال کد تایید','login'=>'ورود موفق','invalid_code'=>'کد اشتباه','send_failed'=>'ارسال ناموفق','rate_limit'=>'محدودیت ارسال','server_error'=>'خطای سرور');
    }
    private static function field($s,$key,$label,$help,$min=1,$max=86400,$type='number') {
        $id='tenoweb-'.$key;
        echo '<div class="tw-field"><label for="'.$id.'">'.esc_html($label).'</label>';
        if($key==='digits') {
            echo '<select id="'.$id.'" name="'.Tenoweb_Mobile_Login::OPTION.'['.$key.']" aria-describedby="'.$id.'-help">';
            for($i=4;$i<=8;$i++) echo '<option value="'.$i.'" '.selected($s[$key],$i,false).'>'.esc_html($i).' رقم</option>';
            echo '</select>';
        } else {
            echo '<input id="'.$id.'" name="'.Tenoweb_Mobile_Login::OPTION.'['.$key.']" type="'.$type.'" lang="en" dir="ltr" value="'.esc_attr($s[$key]).'" aria-describedby="'.$id.'-help" '.($type==='number' ? 'min="'.$min.'" max="'.$max.'" step="1" required' : 'pattern="[a-zA-Z0-9_]+" required').'>';
        }
        echo '<p class="tw-help" id="'.$id.'-help">'.esc_html($help).'</p></div>';
    }
    private static function toggle($s,$key,$title,$help) {
        echo '<label class="tw-toggle-row"><span><strong>'.esc_html($title).'</strong><span class="tw-help">'.esc_html($help).'</span></span><span class="tw-switch"><input type="checkbox" name="'.Tenoweb_Mobile_Login::OPTION.'['.$key.']" value="1" '.checked($s[$key],1,false).'><span aria-hidden="true"></span></span></label>';
    }
    public static function render($plugin) {
        $s=$plugin->settings();$logs=($_GET['tab']??'')==='logs';
        $stored=get_option('tenoweb_mobile_logs',array());$stored=is_array($stored) ? array_values(array_filter($stored,'is_array')) : array();
        $stats=array(array('اتصال پیامکی',!empty($s['api_key']) ? 'کلید ذخیره شده' : 'نیاز به تنظیم',''),array('قالب ورود',$s['template_id'] ? '#'.$s['template_id'] : 'تنظیم نشده',''),array('ثبت گزارش',$s['logging'] ? 'فعال' : 'غیرفعال',''));
        if($logs) $stats=array(array('رویدادهای ذخیره‌شده',count($stored).' / 200',''),array('ورود موفق در این گزارش',count(array_filter($stored,function($r){return ($r['event']??'')==='login';})),'tw-text-success'),array('ثبت گزارش',$s['logging'] ? 'فعال' : 'غیرفعال',''));
        Tenoweb_Mobile_Admin_UI::open($logs,$stats);
        if($logs) { self::logs($s,$stored);Tenoweb_Mobile_Admin_UI::close();return; }
        echo '<form method="post" action="options.php" id="tenoweb-otp-settings" class="tw-settings-form" novalidate>';
        settings_fields('tenoweb_mobile');
        Tenoweb_Mobile_Admin_UI::panel('connection','اتصال پیامکی','کلید پنل و قالب تاییدشده را برای شروع آماده کنید.');
        Tenoweb_Mobile_Admin_UI::connection($s);
        echo '<div class="tw-surface"><div class="tw-subheading"><h3>قالب کد ورود</h3><span class="tw-pill">SMS.ir Verify</span></div><p class="tw-help">قالب باید در پنل پیامکی شما تایید شده باشد و یک بخش برای کد ورود داشته باشد.</p><div class="tw-fields tw-fields--two">';
        self::field($s,'template_id','شناسه قالب','شناسه عددی قالب کد تایید در SMS.ir.',0,PHP_INT_MAX);
        self::field($s,'parameter','نام پارامتر کد','برای #CODE# در متن قالب، CODE وارد کنید.',1,99,'text');
        echo '</div><div class="tw-note">برای ورود پیامکی، کلید و شناسه قالب را ذخیره کنید. ورود با رمز و ثبت‌نام ایمیلی را جداگانه در بخش تجربه ورود کنترل کنید.</div></div></section>';
        Tenoweb_Mobile_Admin_UI::panel('login','تجربه ورود مشتری','طول کد و زمان انتظار برای ارسال مجدد را تنظیم کنید.');
        echo '<div class="tw-split"><div class="tw-surface"><div class="tw-fields">';
        self::toggle($s,'password_login','ورود و بازیابی با رمز عبور','با غیرفعال کردن، حساب‌های مشتری و مشترک فقط با پیامک وارد می‌شوند؛ ورود مدیران وردپرس حفظ می‌شود.');
        self::toggle($s,'password_signup','ثبت‌نام با ایمیل و رمز عبور','به ورود با رمز نیاز دارد. کاربر پیوند ایمیل را باز می‌کند و سپس رمز خود را انتخاب می‌کند.');
        echo '<div class="tw-field"><label for="tenoweb-login-page">برگه ورود اختصاصی</label><select id="tenoweb-login-page" name="tenoweb_mobile_settings[login_page]"><option value="0">خودکار: حساب ووکامرس یا صفحه داخلی افزونه</option>';
        foreach(get_pages(array('post_status'=>'publish')) as $page) echo '<option value="'.(int)$page->ID.'" '.selected($s['login_page'],$page->ID,false).'>'.esc_html($page->post_title).'</option>';
        echo '</select><p class="tw-help">در برگه انتخاب‌شده کد کوتاه <code dir="ltr">[teno_sms_login]</code> را قرار دهید. بدون برگه اختصاصی، صفحه داخلی به‌صورت خودکار آماده است.</p><a class="tw-button tw-button--secondary" href="'.esc_url(Tenoweb_Mobile_Login::account_url()).'" target="_blank" rel="noopener">مشاهده صفحه ورود</a></div>';
        self::field($s,'digits','طول کد تایید','بین 4 تا 8 رقم؛ برای اغلب فروشگاه‌ها 6 رقم مناسب است.');
        self::field($s,'resend','فاصله ارسال مجدد (ثانیه)','مشتری پیش از پایان این زمان نمی‌تواند کد دیگری درخواست کند.',10,3600);
        echo '</div><div class="tw-note">اعتبار کد 10 دقیقه است. ارسال مجدد، کد را تغییر می‌دهد؛ زمان انقضا و تعداد تلاش‌ها تمدید نمی‌شود.</div></div><aside class="tw-preview"><span class="tw-preview-label">پیش‌نمایش تجربه مشتری</span><div class="tw-phone"><span class="tw-phone-speaker"></span><span class="tw-preview-icon">'.Tenoweb_Mobile_Admin_UI::icon('login').'</span><h3>کد تایید را وارد کنید</h3><p>کد به شماره <b dir="ltr">0912•••89</b> ارسال شد.</p><div class="tw-code-preview" data-code-preview dir="ltr">';
        for($i=0;$i<(int)$s['digits'];$i++) echo '<span>•</span>';
        echo '</div><span class="tw-preview-submit">ورود به حساب</span><small>ارسال مجدد پس از <span data-resend-preview>'.esc_html($s['resend']).'</span> ثانیه</small></div><p class="tw-help">این پیش‌نمایش پیامکی ارسال نمی‌کند. ظاهر سایت از قالب فروشگاه پیروی می‌کند.</p></aside></div></section>';
        Teno_Login_Appearance::panel($s);
        Tenoweb_Mobile_Admin_UI::panel('security','امنیت و محدودیت‌ها','تعداد درخواست‌ها را متناسب با ترافیک فروشگاه کنترل کنید.');
        echo '<div class="tw-surface"><div class="tw-subheading"><h3>سیاست ارسال و تایید</h3><div class="tw-actions"><button class="tw-button tw-button--quiet" type="button" data-security-profile="balanced">پیشنهاد متعادل</button><button class="tw-button tw-button--quiet" type="button" data-security-profile="strict">محدودیت بیشتر</button></div></div><p class="tw-help">پیشنهادها فقط مقادیر فرم را تغییر می‌دهند. برای اعمال، تغییرات را ذخیره کنید.</p><div class="tw-fields tw-fields--two">';
        self::field($s,'window','بازه شمارش درخواست‌ها (ثانیه)','3600 ثانیه برابر با یک ساعت است.',60,86400);
        self::field($s,'phone_limit','حداکثر ارسال به هر شماره','در بازه شمارش بالا، چند پیامک به یک شماره مجاز است؟',1,100);
        self::field($s,'ip_limit','حداکثر ارسال از هر IP','کاربران یک شبکه ممکن است IP مشترک داشته باشند.',1,1000);
        self::field($s,'attempts','حداکثر تلاش برای هر کد','ارسال مجدد، شمارنده تلاش‌های ناموفق را صفر نمی‌کند.',1,20);
        echo '</div><div class="tw-note">ورود پیامکی فقط برای نقش مشتری و مشترک است. مدیران از مسیر مدیریت وردپرس وارد می‌شوند؛ تنظیم رمز مشتریان روی دسترسی مدیران اثر ندارد.</div></div></section>';
        Tenoweb_Mobile_Admin_UI::panel('preferences','تنظیمات تکمیلی','ثبت رویداد و سازگاری با فرآیند خرید فروشگاه.');
        echo '<div class="tw-surface tw-toggle-list">';
        self::toggle($s,'logging','ثبت گزارش ورود','تا 200 رویداد با شماره ماسک‌شده نگهداری می‌شود. غیرفعال کردن این گزینه گزارش‌های قبلی را پاک می‌کند.');
        self::toggle($s,'remove_email','اختیاری کردن ایمیل در تسویه‌حساب','فقط برای تسویه‌حساب کلاسیک ووکامرس. پیش از فعال‌سازی، نیاز افزونه‌های دیگر به ایمیل را بررسی کنید.');
        echo '</div><div class="tw-note tw-note--warning">فرم ورود پیامکی و تنظیم ایمیل برای Checkout Blocks ارائه نشده‌اند. برای ورود در فروشگاه‌های دارای تسویه‌حساب بلوکی، از صفحه حساب کاربری استفاده کنید.</div></section>';
        Tenoweb_Mobile_Admin_UI::panel('guide','راهنمای راه‌اندازی','پاسخ کوتاه به سوال‌های رایج و مسیر رفع مشکل.');
        echo '<div class="tw-surface tw-guide"><details open><summary>برای شروع چه کار کنم؟</summary><p>در بخش اتصال، کلید SMS.ir، شناسه قالب تاییدشده و نام پارامتر کد را ذخیره کنید. اتصال را بررسی کنید، سپس در یک مرورگر خارج‌شده از حساب، ورود را با شماره آزمایشی خود انجام دهید.</p></details><details><summary>پیامک به دست مشتری نمی‌رسد</summary><p>ابتدا اتصال و اعتبار پنل را بررسی کنید. نام پارامتر باید دقیقاً با قالب تاییدشده یکسان باشد. گزارش فعالیت را برای تشخیص خطای ارسال یا محدودیت درخواست ببینید.</p></details><details><summary>حساب قدیمی مشتری پیدا نمی‌شود</summary><p>شماره صورتحساب به‌تنهایی مجوز ورود نیست. حساب باید شماره تاییدشده داشته باشد. مشتری می‌تواند از ورود با رمز عبور استفاده کند؛ اتصال حساب‌های قدیمی را پس از احراز مالکیت انجام دهید.</p></details><details><summary>همراه با افزونه پیامک سفارش‌ها</summary><p>هر افزونه به‌تنهایی کار می‌کند. در صورت فعال بودن هر دو، فقط کلید SMS.ir مشترک است؛ قالب‌ها، قوانین و گزارش‌ها جداگانه مدیریت می‌شوند.</p></details></div></section>';
        Tenoweb_Mobile_Admin_UI::save_bar('tenoweb-otp-save','tenoweb-otp-save-status');
        echo '</form>';
        Tenoweb_Mobile_Admin_UI::close();
    }
    private static function logs($s,$stored) {
        $events=self::events();$rows=array_reverse($stored);
        if(!$s['logging']) echo '<div class="tw-note tw-note--warning">ثبت گزارش غیرفعال است. برای ثبت رویدادهای بعدی، آن را در <a href="'.esc_url(Tenoweb_Mobile_Admin_UI::page_url().'#preferences').'">تنظیمات تکمیلی</a> فعال کنید.</div>';
        echo '<section class="tw-surface tw-log-surface"><div class="tw-subheading"><div><h2>رویدادهای ورود</h2><p class="tw-help">آخرین 200 رویداد ذخیره‌شده؛ کد تایید و کلید API در گزارش نیستند.</p></div><button class="tw-button tw-button--secondary" type="button" data-export-table="tenoweb-mobile-log-table">خروجی همه گزارش‌ها CSV</button></div><div class="tw-log-filters"><div class="tw-field"><label for="tenoweb-otp-search">جستجو</label><input type="search" id="tenoweb-otp-search" placeholder="شماره ماسک‌شده یا توضیحات…"></div><div class="tw-field"><label for="tenoweb-otp-event">نوع رویداد</label><select id="tenoweb-otp-event"><option value="">همه رویدادها</option>';
        foreach($events as $key=>$label) echo '<option value="'.esc_attr($key).'">'.esc_html($label).'</option>';
        echo '</select></div><div class="tw-field"><label for="tenoweb-otp-date">تاریخ رویداد</label><input type="date" lang="en" id="tenoweb-otp-date" dir="ltr"></div><button type="button" class="tw-button tw-button--quiet" data-reset-log-filters>پاک کردن فیلترها</button></div><div class="tw-table-meta"><span id="tenoweb-otp-log-count" role="status">'.count($rows).' رویداد</span><span>شماره‌های ماسک‌شده</span></div><div class="tw-table-scroll"><table class="tw-table tenoweb-otp-logs" id="tenoweb-mobile-log-table"><thead><tr><th scope="col">زمان</th><th scope="col">رویداد</th><th scope="col">شماره موبایل</th><th scope="col">توضیحات</th></tr></thead><tbody>';
        foreach($rows as $row) {
            $event=$row['event']??'';
            echo '<tr data-event="'.esc_attr($event).'" data-date="'.esc_attr(substr($row['time']??'',0,10)).'"><td dir="ltr">'.esc_html($row['time']??'').'</td><td><span class="tw-pill '.(in_array($event,array('sent','login'),true) ? 'tw-pill--success' : 'tw-pill--warning').'">'.esc_html($events[$event]??$event).'</span></td><td dir="ltr">'.esc_html($row['phone']??'').'</td><td>'.esc_html($row['status']??'—').'</td></tr>';
        }
        echo '</tbody></table></div><p class="tw-empty tenoweb-otp-empty" '.($rows ? 'hidden' : '').'>هنوز گزارشی ثبت نشده است.</p><div class="tw-pagination tenoweb-otp-pagination" hidden><button type="button" class="tw-button tw-button--quiet" id="tenoweb-otp-prev">قبلی</button><span id="tenoweb-otp-page" role="status"></span><button type="button" class="tw-button tw-button--quiet" id="tenoweb-otp-next">بعدی</button></div></section><form method="post" class="tw-log-delete tenoweb-otp-clear" data-confirm="همه گزارش‌های ذخیره‌شده پاک شوند؟ این کار قابل بازگشت نیست.">';
        wp_nonce_field('tenoweb_clear_logs');
        echo '<span class="tw-help">پاک کردن گزارش‌ها روی حساب مشتریان اثری ندارد.</span><button class="tw-button tw-button--danger-quiet" type="submit" name="tenoweb_clear">پاک کردن همه گزارش‌ها</button></form>';
    }
}
