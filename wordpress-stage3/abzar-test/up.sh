#!/bin/bash
# برگشت به پایگاه داده‌ی مرحله‌ی ۲ + داده‌ی ساختگی قدیمی، بعد به‌روزرسانی به مرحله‌ی ۳
cd /home/user/stage2; S2=base/wordpress-stage2; S3=/home/user/classic-nav/wordpress-stage3; P=sites/new/wp-content/plugins
# اول فایل‌ها و PHP، تا درخواست عقب‌مانده‌ای جدول تازه را زودتر از داده‌ی قدیمی نسازد
for p in login card-receipt shop; do ln -sfn /home/user/stage2/$S2/classicnav-$p $P/classicnav-$p; done
pkill -USR2 -x php-fpm8.3; sleep 1
mysql -uroot cn_new < clean-new.sql
mysql -uroot -N -e "select table_name from information_schema.tables where table_schema='cn_new' and (table_name like '%cnl\_%' or table_name like '%cnsec%')" | while read t; do mysql -uroot cn_new -e "drop table $t"; done
rm -rf sites/classicnav-private sites/new/wp-content/uploads/cn-receipts; rm -f $P/classicnav-security
./wp new eval '
foreach([["old1","+989121110001"],["dup1","+989121110002"],["dup2","+989121110002"]] as [$l,$p]){$id=wp_insert_user(["user_login"=>$l,"user_pass"=>"p","user_email"=>"$l@example.test","role"=>"customer"]);update_user_meta($id,"cnl_phone",$p);}
$o=wc_create_order(["status"=>"completed"]);$o->set_payment_method("cncr");$d=cncr_dir();$n="order-".$o->get_id()."-OLDrandom1234.png";copy("/tmp/r.png","$d/$n");$o->update_meta_data("_cncr_receipt",$n);$o->set_date_created(time()-90*86400);$o->set_date_completed(time()-80*86400);$o->save();echo $n;'
for p in login card-receipt shop security; do ln -sfn $S3/classicnav-$p $P/classicnav-$p; done
[ -d $P/two-factor ] || unzip -qo dl/two-factor.zip -d $P
./wp new plugin activate two-factor classicnav-security
pkill -USR2 -x php-fpm8.3; sleep 1
curl -s -o /dev/null http://127.0.0.1:8102/
# حالت آزمایشی روشن و محدودیت سفارش خاموش، چون این تست‌ها ده‌ها سفارش پشت هم می‌سازند (محدودیت‌ها در test_shop.py تست می‌شوند)
./wp new option update cns_options '{"trial":"yes","open_customer":0,"open_ip":0,"noshow":0}' --format=json
mysqldump -uroot cn_new > s3.sql
