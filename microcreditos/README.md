<p align="center"><a href="https://laravel.com" target="_blank"><img src="https://raw.githubusercontent.com/laravel/art/master/logo-lockup/5%20SVG/2%20CMYK/1%20Full%20Color/laravel-logolockup-cmyk-red.svg" width="400" alt="Laravel Logo"></a></p>

<p align="center">
<a href="https://github.com/laravel/framework/actions"><img src="https://github.com/laravel/framework/workflows/tests/badge.svg" alt="Build Status"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/dt/laravel/framework" alt="Total Downloads"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/v/laravel/framework" alt="Latest Stable Version"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/l/laravel/framework" alt="License"></a>
</p>

## Lembretes automáticos por WhatsApp

Os lembretes são enviados apenas para clientes com consentimento marcado no cadastro. Por padrão, o sistema envia um aviso três dias antes do vencimento, outro no primeiro dia de atraso e, se a dívida continuar aberta, semanalmente. Os envios são registados e não são repetidos para o mesmo empréstimo e período.

Configure no ambiente de produção:

```env
WHATSAPP_ACCESS_TOKEN=
WHATSAPP_PHONE_NUMBER_ID=
WHATSAPP_API_VERSION=v22.0
WHATSAPP_REMINDER_TEMPLATE=
WHATSAPP_REMINDER_LANGUAGE=pt_BR
WHATSAPP_REMINDER_DAYS_BEFORE=3
```

`WHATSAPP_REMINDER_TEMPLATE` deve ser o nome de um modelo aprovado pela Meta com quatro parâmetros de texto no corpo, nesta ordem: nome do cliente, situação do vencimento, data de vencimento e saldo. O comando não envia mensagens se as credenciais ou o modelo não estiverem configurados.

Depois de aplicar as migrações, configure o cron do servidor para executar `php artisan schedule:run` a cada minuto. O agendamento envia os lembretes diariamente às 08:00, hora de Maputo. É possível testar manualmente com `php artisan whatsapp:send-loan-reminders`.

## Sessões e verificação de acesso

As sessões expiram após 15 minutos de inatividade e o cookie termina quando o navegador é fechado. Cada início de sessão por palavra-passe ou Google exige um código de seis dígitos enviado ao email da conta; o código expira em 10 minutos e as tentativas e reenvios têm limites.

Confirme também estes valores no ambiente de produção existente, pois os valores atuais em `.env` substituem os padrões:

```env
SESSION_LIFETIME=15
SESSION_EXPIRE_ON_CLOSE=true
```

Configure um transporte real de email antes de publicar. Para Resend, defina `RESEND_API_KEY` e `MAIL_FROM_ADDRESS` como um endereço remetente verificado no Resend. Em alternativa, configure `MAIL_MAILER=smtp` e as credenciais SMTP. O transporte `log` é recusado para estes códigos para evitar que apareçam nos logs. Execute `php artisan migrate --force` e atualize a cache de configuração depois da atualização.

## Documentos dos clientes

Os novos documentos são guardados no disco privado (`storage/app/private/clients/documents`). Imagens JPEG, PNG e WebP até 5 MB são orientadas e redimensionadas para no máximo 1600 x 1600 px, convertidas para JPEG com qualidade 78 e servidas apenas a utilizadores autenticados com acesso ao cliente. PDFs são mantidos sem recompressão e limitados a 3 MB. A extensão PHP GD tem de estar ativa no alojamento para processar imagens; sem ela, o upload da imagem falha com uma mensagem explícita. Os formatos aceites são JPG, JPEG, PNG, WebP e PDF.

Após a atualização, ative a extensão GD e confirme que `storage/app/private` tem permissões de escrita no Alwaysdata. Execute `php artisan clients:migrate-documents` para mover documentos existentes da pasta pública `../clients` para o armazenamento privado, comprimindo as imagens e removendo os ficheiros antigos apenas após a migração bem-sucedida. Faça uma cópia de segurança antes de executar o comando. Os ficheiros que não forem encontrados são reportados e os respetivos registos não são alterados.

## About Laravel

Laravel is a web application framework with expressive, elegant syntax. We believe development must be an enjoyable and creative experience to be truly fulfilling. Laravel takes the pain out of development by easing common tasks used in many web projects, such as:

- [Simple, fast routing engine](https://laravel.com/docs/routing).
- [Powerful dependency injection container](https://laravel.com/docs/container).
- Multiple back-ends for [session](https://laravel.com/docs/session) and [cache](https://laravel.com/docs/cache) storage.
- Expressive, intuitive [database ORM](https://laravel.com/docs/eloquent).
- Database agnostic [schema migrations](https://laravel.com/docs/migrations).
- [Robust background job processing](https://laravel.com/docs/queues).
- [Real-time event broadcasting](https://laravel.com/docs/broadcasting).

Laravel is accessible, powerful, and provides tools required for large, robust applications.

## Learning Laravel

Laravel has the most extensive and thorough [documentation](https://laravel.com/docs) and video tutorial library of all modern web application frameworks, making it a breeze to get started with the framework. You can also check out [Laravel Learn](https://laravel.com/learn), where you will be guided through building a modern Laravel application.

If you don't feel like reading, [Laracasts](https://laracasts.com) can help. Laracasts contains thousands of video tutorials on a range of topics including Laravel, modern PHP, unit testing, and JavaScript. Boost your skills by digging into our comprehensive video library.

## Laravel Sponsors

We would like to extend our thanks to the following sponsors for funding Laravel development. If you are interested in becoming a sponsor, please visit the [Laravel Partners program](https://partners.laravel.com).

### Premium Partners

- **[Vehikl](https://vehikl.com)**
- **[Tighten Co.](https://tighten.co)**
- **[Kirschbaum Development Group](https://kirschbaumdevelopment.com)**
- **[64 Robots](https://64robots.com)**
- **[Curotec](https://www.curotec.com/services/technologies/laravel)**
- **[DevSquad](https://devsquad.com/hire-laravel-developers)**
- **[Redberry](https://redberry.international/laravel-development)**
- **[Active Logic](https://activelogic.com)**

## Contributing

Thank you for considering contributing to the Laravel framework! The contribution guide can be found in the [Laravel documentation](https://laravel.com/docs/contributions).

## Code of Conduct

In order to ensure that the Laravel community is welcoming to all, please review and abide by the [Code of Conduct](https://laravel.com/docs/contributions#code-of-conduct).

## Security Vulnerabilities

If you discover a security vulnerability within Laravel, please send an e-mail to Taylor Otwell via [taylor@laravel.com](mailto:taylor@laravel.com). All security vulnerabilities will be promptly addressed.

## License

The Laravel framework is open-sourced software licensed under the [MIT license](https://opensource.org/licenses/MIT).
