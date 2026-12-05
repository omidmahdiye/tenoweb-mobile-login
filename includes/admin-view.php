<?php
defined('ABSPATH') || exit;
final class Tenoweb_OTP_Admin_View {
    public static function events() { return array('sent'=>'ارسال کد تایید','login'=>'ورود موفق','invalid_code'=>'کد اشتباه','send_failed'=>'ارسال ناموفق','rate_limit'=>'محدودیت ارسال','server_error'=>'خطای سرور'); }
    private static function field($s,$key,$label,$help,$type='number',$min=1,$max=86400) {
        echo '<div class="tenoweb-otp-field"><label for="tenoweb-'.esc_attr($key).'">'.esc_html($label).'</label>';
        if($key==='digits') {
            echo '<select id="tenoweb-digits" name="'.Tenoweb_Mobile_Login::OPTION.'[digits]">';
            for($i=4;$i<=8;$i++) echo '<option value="'.$i.'" '.selected($s[$key],$i,false).'>'.esc_html($i).' رقمی</option>';
            echo '</select>';
        } else {
            $secret=$key==='api_key';
            echo '<div class="tenoweb-otp-input"><input id="tenoweb-'.esc_attr($key).'" name="'.Tenoweb_Mobile_Login::OPTION.'['.esc_attr($key).']" type="'.esc_attr($type).'" dir="ltr" value="'.esc_attr($secret ? '' : $s[$key]).'" '.($type==='number' ? 'min="'.$min.'" max="'.$max.'" step="1"' : '').($secret ? ' placeholder="'.(!empty($s[$key]) ? 'کلید ذخیره شده است؛ برای حفظ آن خالی بگذارید' : 'کلید API پنل SMS.ir').'" autocomplete="new-password"' : ' autocomplete="off"').'>';
            if($type==='password') echo '<button type="button" class="button tenoweb-otp-reveal" aria-controls="tenoweb-api_key" aria-pressed="false">نمایش</button>';
            echo '</div>';
            if($secret) echo '<label class="tenoweb-otp-clear-key"><input type="checkbox" name="'.Tenoweb_Mobile_Login::OPTION.'[clear_api_key]" value="1"> پاک کردن کلید مشترک SMS.ir</label>';
        }
        echo '<p class="description">'.esc_html($help).'</p></div>';
    }
    private static function toggle($s,$key,$title,$help) {
        echo '<div class="tenoweb-otp-toggle"><label><input type="checkbox" name="'.Tenoweb_Mobile_Login::OPTION.'['.esc_attr($key).']" value="1" '.checked($s[$key],1,false).'> '.esc_html($title).'</label><p class="description">'.esc_html($help).'</p></div>';
    }
    public static function render($plugin) {
        $s=$plugin->settings(); $logs=($_GET['tab']??'')==='logs';
        echo '<div class="wrap tenoweb-otp" dir="rtl"><header class="tenoweb-otp-header"><div><span class="tenoweb-otp-eyebrow">TENOWEB · WOOCOMMERCE</span><h1>ورود با موبایل</h1><p>ورود و ثبت‌نام مشتریان با یک کد تایید پیامکی.</p></div><span class="tenoweb-otp-provider">Tenoweb | SMS.ir</span></header>'; settings_errors();
        echo '<nav class="tenoweb-otp-tabs" aria-label="بخش‌های ورود با موبایل"><a '.(!$logs ? 'class="is-active" aria-current="page"' : '').' href="'.esc_url(admin_url('admin.php?page=tenoweb-mobile')).'">تنظیمات ورود</a><a '.($logs ? 'class="is-active" aria-current="page"' : '').' href="'.esc_url(admin_url('admin.php?page=tenoweb-mobile&tab=logs')).'">گزارش کدهای تایید</a>';
        if(class_exists('Tenoweb_Order_SMS')) echo '<a href="'.esc_url(admin_url('admin.php?page=tenoweb-order-sms')).'">پیامک سفارش‌ها</a>';
        echo '</nav>';
        if($logs) { self::logs($s); echo '</div>'; return; }
        echo '<div class="tenoweb-otp-overview"><div class="tenoweb-otp-overview-card"><span class="tenoweb-otp-label">وضعیت اتصال پیامک</span><strong class="tenoweb-otp-state '.($s['api_key'] && $s['template_id'] ? 'is-ready' : 'is-incomplete').'">'.($s['api_key'] && $s['template_id'] ? 'آماده استفاده' : 'نیاز به تکمیل').'</strong><p class="description">کلید SMS.ir بین افزونه‌های Tenoweb مشترک است؛ آن را فقط در یکی از صفحات تنظیم کنید.</p><a href="#tenoweb-otp-connection">تنظیم اتصال</a></div><div class="tenoweb-otp-overview-card"><span class="tenoweb-otp-label">شارژ پنل پیامکی</span>'; $plugin->credit(); echo '<p class="description">اعتبار از پنل SMS.ir دریافت می‌شود.</p></div></div>';
        echo '<nav class="tenoweb-otp-jump" aria-label="رفتن به بخش تنظیمات"><a href="#tenoweb-otp-connection">اتصال</a><a href="#tenoweb-otp-code">کد تایید</a><a href="#tenoweb-otp-limits">محدودیت‌ها</a><a href="#tenoweb-otp-options">گزارش و تسویه‌حساب</a></nav>';
        echo '<form method="post" action="options.php" id="tenoweb-otp-settings">'; settings_fields('tenoweb_mobile');
        echo '<section class="tenoweb-otp-section" id="tenoweb-otp-connection"><div class="tenoweb-otp-section-title"><span class="tenoweb-otp-step">۱</span><div><h2>اتصال به SMS.ir</h2><p>اطلاعات اتصال و قالب تایید را از پنل پیامکی وارد کنید.</p></div></div><div class="tenoweb-otp-fields">';
        self::field($s,'api_key','کلید API مشترک','برای ورود با موبایل و پیامک سفارش‌ها از یک کلید استفاده می‌شود.','password');
        self::field($s,'template_id','شناسه قالب کد تایید','شناسه عددی قالب تاییدشده در پنل پیامکی.','number',0,PHP_INT_MAX);
        self::field($s,'parameter','نام بخش کد در قالب','مثلاً برای #CODE# در متن قالب، CODE وارد کنید.','text');
        echo '</div></section><section class="tenoweb-otp-section" id="tenoweb-otp-code"><div class="tenoweb-otp-section-title"><span class="tenoweb-otp-step">۲</span><div><h2>کد تایید و ارسال مجدد</h2><p>مدت اعتبار و زمان انتظار مشتری را مشخص کنید.</p></div></div><div class="tenoweb-otp-fields">';
        self::field($s,'digits','طول کد تایید','معمولاً کد ۵ یا ۶ رقمی مناسب است.');
        self::field($s,'resend','فاصله ارسال مجدد (ثانیه)','تا پایان این زمان، ارسال مجدد غیرفعال است.','number',10,3600);
        echo '</div><p class="tenoweb-otp-info">کد تایید پس از ۱۰ دقیقه منقضی می‌شود. ارسال مجدد کد تازه‌ای می‌فرستد؛ زمان انقضا و تعداد تلاش‌های باقی‌مانده تغییر نمی‌کند.</p></section>';
        echo '<section class="tenoweb-otp-section" id="tenoweb-otp-limits"><div class="tenoweb-otp-section-title"><span class="tenoweb-otp-step">۳</span><div><h2>محدودیت ارسال و تلاش ورود</h2><p>درخواست‌ها را برای کاهش ارسال ناخواسته کنترل کنید.</p></div></div><div class="tenoweb-otp-fields">';
        self::field($s,'window','بازه شمارش درخواست‌ها (ثانیه)','مثلاً ۳۶۰۰ ثانیه برابر با یک ساعت است.','number',60,86400);
        self::field($s,'phone_limit','حداکثر ارسال به هر شماره','در بازه تعیین‌شده، برای یک شماره چند پیامک مجاز است؟','number',1,100);
        self::field($s,'ip_limit','حداکثر ارسال از هر IP','در همان بازه، چند درخواست از یک اتصال مجاز است؟','number',1,1000);
        self::field($s,'attempts','حداکثر تلاش برای وارد کردن کد','برای هر کد تایید؛ ارسال مجدد کد را تغییر نمی‌دهد و شمارنده تلاش را صفر نمی‌کند.','number',1,20);
        echo '</div></section><section class="tenoweb-otp-section" id="tenoweb-otp-options"><div class="tenoweb-otp-section-title"><span class="tenoweb-otp-step">۴</span><div><h2>گزارش‌ها و تسویه‌حساب</h2><p>گزینه‌های تکمیلی برای مدیریت فروشگاه.</p></div></div><div class="tenoweb-otp-options">';
        self::toggle($s,'logging','ثبت گزارش کدهای تایید','شماره‌ها به‌صورت ماسک‌شده ثبت می‌شوند؛ کد تایید ذخیره نمی‌شود. حداکثر ۲۰۰ رویداد. غیرفعال کردن این گزینه گزارش‌های ذخیره‌شده را پاک می‌کند.');
        self::toggle($s,'remove_email','اختیاری کردن ایمیل در تسویه‌حساب','برای تسویه‌حساب کلاسیک ووکامرس؛ سازگاری Checkout Blocks نیاز به تنظیم جداگانه دارد.');
        echo '</div></section><div class="tenoweb-otp-save"><span role="status" id="tenoweb-otp-save-status">پس از تغییر تنظیمات، ذخیره کنید.</span>'; submit_button('ذخیره تغییرات','primary','submit',false); echo '</div></form></div>';
    }
    private static function logs($s) {
        $events=self::events();$rows=array_reverse(get_option('tenoweb_mobile_logs',array()));
        echo '<div class="tenoweb-otp-log-heading"><div><h2>گزارش کدهای تایید</h2><p>شماره‌ها ماسک می‌شوند؛ کد تایید و کلید API در گزارش ذخیره نمی‌شود.</p></div><span class="tenoweb-otp-badge">'.($s['logging'] ? 'ثبت گزارش فعال است' : 'ثبت گزارش غیرفعال است').'</span></div>';
        echo '<div class="tenoweb-otp-log-tools"><input type="search" id="tenoweb-otp-search" aria-label="جستجوی گزارش‌ها" placeholder="جستجوی شماره ماسک‌شده یا زمان…"><select id="tenoweb-otp-event" aria-label="نوع رویداد"><option value="">همه رویدادها</option>';
        foreach($events as $key=>$label) echo '<option value="'.esc_attr($key).'">'.esc_html($label).'</option>';
        echo '</select><span id="tenoweb-otp-log-count" role="status">'.count($rows).' رویداد</span></div><div class="tenoweb-otp-table-wrap"><table class="widefat tenoweb-otp-logs"><thead><tr><th>زمان</th><th>رویداد</th><th>شماره ماسک‌شده</th><th>توضیحات</th></tr></thead><tbody>';
        foreach($rows as $row) {
            $event=$row['event']??'';
            echo '<tr data-event="'.esc_attr($event).'">';
            echo '<td dir="ltr">'.esc_html($row['time']??'').'</td><td><span class="tenoweb-otp-event '.(in_array($event,array('sent','login'),true) ? 'is-success' : 'is-error').'">'.esc_html($events[$event]??$event).'</span></td><td dir="ltr">'.esc_html($row['phone']??'').'</td><td>'.esc_html($row['status']??'').'</td></tr>';
        }
        echo '</tbody></table><p class="tenoweb-otp-empty" '.($rows ? 'hidden' : '').'>هنوز گزارشی ثبت نشده است.</p></div><div class="tenoweb-otp-pagination" hidden><button type="button" class="button" id="tenoweb-otp-prev">قبلی</button><span id="tenoweb-otp-page" role="status"></span><button type="button" class="button" id="tenoweb-otp-next">بعدی</button></div>';
        echo '<form method="post" class="tenoweb-otp-clear">'; wp_nonce_field('tenoweb_clear_logs'); submit_button('پاک کردن همه گزارش‌ها','secondary','tenoweb_clear',false); echo '</form>';
    }
}
