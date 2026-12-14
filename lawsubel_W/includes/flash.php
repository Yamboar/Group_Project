<?php
function setFlash(string $type, string $message): void {
    startSecureSession();
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

function getFlash(): ?array {
    startSecureSession();
    $flash = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);
    return $flash;
}

function renderFlash(): void {
    $flash = getFlash();
    if (!$flash) return;
    $type = e($flash['type']);
    $msg  = e($flash['message']);
    echo "<div class=\"alert alert--{$type}\" role=\"alert\">{$msg}</div>";
}
