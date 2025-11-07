<?php
// دالة تحفظ الصورة وترجع المسار النسبى او null عند الفشل
function saveImage(array $file, string $subdir = 'uploaded_img'): ?string {
    // تحقق اساسي
    if (!isset($file['tmp_name']) || $file['error'] !== UPLOAD_ERR_OK) return null;

    // السماح بالامتدادات التالية فقط
    $allowed = ['jpg','jpeg','png','webp'];
    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    if (!in_array($ext, $allowed, true)) return null;

    // حد اقصى 2MB
    if ($file['size'] > 2 * 1024 * 1024) return null;

    // انشاء المجلد اذا غير موجود
    $baseDir = dirname(__DIR__) . DIRECTORY_SEPARATOR . $subdir;
    if (!is_dir($baseDir)) {
        if (!mkdir($baseDir, 0755, true)) return null;
    }

    // اسم فريد للصورة لمنع التضارب
    $newName = uniqid('meal_', true) . '.' . $ext;
    $destFs  = $baseDir . DIRECTORY_SEPARATOR . $newName;        // مسار فعلي على القرص
    $destUrl = $subdir . '/' . $newName;                          // مسار نسبى للتخزين في DB/HTML

    // نقل الملف المؤقت الى مكانه النهائي
    if (!move_uploaded_file($file['tmp_name'], $destFs)) return null;

    return $destUrl;
}