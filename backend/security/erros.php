<?php

set_exception_handler(static function (Throwable $erro): void {
    error_log('[Rendfy] Erro não tratado: ' . $erro->getMessage());
    http_response_code(500);
    echo 'Ocorreu um erro inesperado. Tente novamente mais tarde.';
});

