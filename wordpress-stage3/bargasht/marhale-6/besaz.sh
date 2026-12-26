#!/bin/bash
# بسته‌ی بازگشت به مرحله‌ی ششم: فروشگاه ۱٫۹ با پل، قالب ۲٫۸ و کارت به کارت ۱٫۵. اجرا: besaz.sh پوشه‌ی‌خروجی
set -e; H=fdd8e92; OUT=$(mkdir -p "$1" && cd "$1" && pwd); ME=$(cd "$(dirname "$0")" && pwd); cd "$ME/../.."; T=$(mktemp -d)
git archive $H classicnav-shop classicnav classicnav-card-receipt | tar -x -C "$T"
cp "$ME/bridge.php" "$T/classicnav-shop/inc/bridge.php"
echo "require __DIR__ . '/inc/bridge.php';" >> "$T/classicnav-shop/classicnav-shop.php"
cd "$T"; rm -f "$OUT"/classicnav-{shop,theme,card-receipt}.zip
zip -qr "$OUT/classicnav-shop.zip" classicnav-shop; zip -qr "$OUT/classicnav-card-receipt.zip" classicnav-card-receipt; zip -qr "$OUT/classicnav-theme.zip" classicnav
rm -rf "$T"
