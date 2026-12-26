#!/bin/bash
# نصب کاملاً تازه برای test_yekja.js: وردپرس و ووکامرس خام، بعد فایل‌های zip واقعی از راه نصب‌کننده‌ی خود وردپرس، و ورود ۳۶ کالا
# اجرا: yekja.sh پوشه‌ی‌فایل‌های‌نصب [نام درگاه]
set -e; N=${2:-yekja}; P=${3:-8155}; H=/srv/$N; Z=${1:-/tmp/w/zip}; D=/home/user/stage2/dl
pkill -f -- "-S 127.0.0.1:$P" || true; rm -rf $H; mkdir -p $H/tmp $H/zip; unzip -q $D/wp.zip -d $H/tmp; mv $H/tmp/wordpress $H/site; unzip -q $D/wc.zip -d $H/site/wp-content/plugins
cp $D/wp-cli.phar $H/; cp /home/user/stage5/router.php $H/; cp $Z/*.zip $H/zip/; mkdir -p $H/site/wp-content/mu-plugins; cp /home/user/stage5/site/wp-content/mu-plugins/mock.php $H/site/wp-content/mu-plugins/; cp "$(dirname "$0")/mock-zibal.php" $H/site/wp-content/mu-plugins/
cp -r /home/user/stage2/sites/new/wp-content/plugins/two-factor /home/user/stage2/sites/new/wp-content/plugins/classicnav-setup $H/site/wp-content/plugins/
chown -R nobody:nogroup $H; mysql -e "drop database if exists cn_$N; create database cn_$N character set utf8mb4; grant all on cn_$N.* to 'bz'@'127.0.0.1'"
cat > $H/wp <<X
#!/bin/bash
cd $H; exec runuser -u nobody -- env HOME=$H php -d memory_limit=512M -d error_reporting=0 $H/wp-cli.phar --path=$H/site "\$@"
X
chmod 755 $H/wp; W=$H/wp
$W config create --dbname=cn_$N --dbuser=bz --dbpass=bz --dbhost=127.0.0.1 --skip-check --quiet
for x in WP_HTTP_BLOCK_EXTERNAL:true WP_DEBUG:true WP_DEBUG_LOG:true WP_DEBUG_DISPLAY:false; do $W config set ${x%%:*} ${x##*:} --raw --quiet; done
$W core install --url=http://127.0.0.1:$P --title='کلاسیک ناو' --admin_user=admin --admin_password=admin --admin_email=a@example.test --skip-email --quiet
$W eval "foreach([\"siteurl\",\"home\"] as \$k)update_option(\$k,\"http://127.0.0.1:$P\");"; $W rewrite structure '/%postname%/' --quiet; $W plugin activate woocommerce --quiet
$W eval 'foreach(["woocommerce_default_country"=>"IR","woocommerce_currency"=>"IRT","woocommerce_price_num_decimals"=>0,"woocommerce_coming_soon"=>"no","blog_public"=>0] as $k=>$v)update_option($k,$v);update_option("woocommerce_onboarding_profile",["skipped"=>true]);delete_transient("_wc_activation_redirect");'
$W plugin activate two-factor --quiet; for p in shop card-receipt zibal invoice login security import; do [ -f $H/zip/classicnav-$p.zip ] || continue; $W plugin install $H/zip/classicnav-$p.zip --activate --quiet; done
$W theme install $H/zip/classicnav-theme.zip --activate --quiet
(cd $H; runuser -u nobody -- env PHP_CLI_SERVER_WORKERS=4 php -d memory_limit=512M -S 127.0.0.1:$P -t site router.php >/dev/null 2>&1 &)
$W plugin activate classicnav-setup --quiet; $W eval 'wp_set_current_user(1);foreach(cnsu_run() as [$ok,$t])echo $ok?"ok ":"!! ",$t,"\n";'
$W plugin list --field=name,version,status --format=csv 2>/dev/null || $W plugin list
$W eval 'wp_set_current_user(1);foreach(cni_data() as $r)cni_import($r);echo "مشکل واردسازی: ",count(cni_check()),"\n";update_option("woocommerce_cncr_settings",["enabled"=>"yes","title"=>"کارت به کارت","card_number"=>"6037990000000000","card_holder"=>"آزمایشی","bank"=>"آزمایشی","cancel_days"=>"2"]);update_option("woocommerce_cnzb_settings",["enabled"=>"yes","mode"=>"test","title"=>"پرداخت آنلاین"]);cnl_save(["provider"=>"kavenegar","api_key"=>"X","template"=>"y","ip_hourly"=>300]);'
rm -f $H/site/wp-content/debug.log /tmp/{sms,mp,mail}-cn_$N.jsonl
