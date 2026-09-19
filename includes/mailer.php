<?php
declare(strict_types=1);

/** @return string[] Exact environment settings needed before SMTP can be used. */
function smtp_configuration_errors(): array {
    $missing=[];
    foreach (['SMTP_HOST'=>SMTP_HOST,'SMTP_USERNAME'=>SMTP_USERNAME,'SMTP_PASSWORD'=>SMTP_PASSWORD,'SMTP_FROM_EMAIL'=>SMTP_FROM_EMAIL,'SMTP_FROM_NAME'=>SMTP_FROM_NAME] as $name=>$value) {
        if ($value==='') $missing[]=$name;
    }
    if (SMTP_PORT < 1 || SMTP_PORT > 65535) $missing[]='SMTP_PORT';
    if (!in_array(SMTP_ENCRYPTION,['tls','ssl','none'],true)) $missing[]='SMTP_ENCRYPTION (use tls, ssl, or none)';
    if (SMTP_FROM_EMAIL!=='' && !filter_var(SMTP_FROM_EMAIL,FILTER_VALIDATE_EMAIL)) $missing[]='SMTP_FROM_EMAIL (invalid email)';
    return $missing;
}

function smtp_response($socket): array {
    $response='';
    do { $line=fgets($socket,1024); if ($line===false) return [false,'SMTP server closed the connection.']; $response.=$line; } while (isset($line[3]) && $line[3]==='-');
    $code=(int)substr($response,0,3);
    return [$code>=200 && $code<400,trim($response)];
}

function smtp_command($socket,string $command): array {
    if (fwrite($socket,$command."\r\n")===false) return [false,'Could not write to the SMTP server.'];
    return smtp_response($socket);
}

function smtp_html(string $value): string { return htmlspecialchars($value,ENT_QUOTES,'UTF-8'); }

/** Sends faculty credentials through configured SMTP and never falls back to PHP mail(). */
function send_faculty_welcome_email(string $name,string $email,string $temporaryPassword): array {
    $missing=smtp_configuration_errors();
    if ($missing) return [false,'SMTP is not configured. Missing or invalid: '.implode(', ',$missing).'.'];
    if (!filter_var($email,FILTER_VALIDATE_EMAIL)) return [false,'The faculty email address is invalid.'];

    $target=(SMTP_ENCRYPTION==='ssl'?'ssl://':'').SMTP_HOST.':'.SMTP_PORT;
    $socket=@stream_socket_client($target,$errno,$error,15,STREAM_CLIENT_CONNECT);
    if (!$socket) return [false,'Could not connect to the SMTP server.'];
    stream_set_timeout($socket,15);
    [$ok,$detail]=smtp_response($socket);
    if ($ok) [$ok,$detail]=smtp_command($socket,'EHLO truemark.local');
    if ($ok && SMTP_ENCRYPTION==='tls') {
        [$ok,$detail]=smtp_command($socket,'STARTTLS');
        if ($ok && !stream_socket_enable_crypto($socket,true,STREAM_CRYPTO_METHOD_TLS_CLIENT)) { $ok=false; $detail='Could not establish the SMTP TLS connection.'; }
        if ($ok) [$ok,$detail]=smtp_command($socket,'EHLO truemark.local');
    }
    if ($ok) [$ok,$detail]=smtp_command($socket,'AUTH LOGIN');
    if ($ok) [$ok,$detail]=smtp_command($socket,base64_encode(SMTP_USERNAME));
    if ($ok) [$ok,$detail]=smtp_command($socket,base64_encode(SMTP_PASSWORD));
    if ($ok) [$ok,$detail]=smtp_command($socket,'MAIL FROM:<'.SMTP_FROM_EMAIL.'>');
    if ($ok) [$ok,$detail]=smtp_command($socket,'RCPT TO:<'.$email.'>');
    if ($ok) [$ok,$detail]=smtp_command($socket,'DATA');

    $loginUrl='http://localhost'.BASE_URL.'/login.php';
    $html='<!doctype html><html><body style="margin:0;padding:24px;background:#f5f7fb;font-family:Arial,sans-serif;color:#17213b"><table role="presentation" width="100%" cellspacing="0" cellpadding="0"><tr><td align="center"><table role="presentation" width="600" cellspacing="0" cellpadding="0" style="max-width:600px;background:#fff;border-radius:16px;overflow:hidden"><tr><td style="padding:28px 32px;background:#17213b;color:#fff"><strong style="font-size:22px"><span style="color:#7dd3fc">TRUE</span> MARK</strong></td></tr><tr><td style="padding:32px"><h1 style="margin:0 0 16px;font-size:24px">Welcome to TrueMark</h1><p>Hello '.smtp_html($name).',</p><p>Your TrueMark faculty account has been created by the administrator.</p><div style="margin:24px 0;padding:18px;background:#f5f8ff;border-radius:10px"><strong>Login details</strong><p style="margin:12px 0 0"><strong>Email:</strong> '.smtp_html($email).'<br><strong>Temporary Password:</strong> '.smtp_html($temporaryPassword).'</p></div><p><a href="'.smtp_html($loginUrl).'" style="display:inline-block;padding:12px 18px;background:#2563eb;color:#fff;text-decoration:none;border-radius:8px">Sign in to TrueMark</a></p><p>For security, please change your password after your first login.</p><p>Regards,<br>TrueMark Administration</p></td></tr></table></td></tr></table></body></html>';
    $message='From: '.SMTP_FROM_NAME.' <'.SMTP_FROM_EMAIL.">\r\n".'To: '.$email."\r\n".'Subject: Welcome to TrueMark - Faculty Account Created'."\r\n".'MIME-Version: 1.0'."\r\n".'Content-Type: text/html; charset=UTF-8'."\r\n\r\n".$html;
    if ($ok) { $message=preg_replace('/(?m)^\./','..',$message); $ok=fwrite($socket,$message."\r\n.\r\n")!==false; if ($ok) [$ok,$detail]=smtp_response($socket); }
    @fwrite($socket,"QUIT\r\n"); fclose($socket);
    return $ok?[true,'Email sent.']:[false,'SMTP delivery failed.'];
}
