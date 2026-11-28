# Software para despachos de abogados con Laravel y Livewire

La aplicación de Arcos Abogados, un despacho inventado de Sevilla, con sus clientes, sus expedientes y los plazos procesales de cada uno. Al apuntar una notificación, la aplicación calcula el día en que vence el plazo con las reglas de la Ley de Enjuiciamiento Civil, enseña los días inhábiles que se ha saltado y avisa cada mañana por email al abogado responsable de lo que está a punto de vencer.

El cómputo sigue la LEC:

- El plazo empieza a contar el día siguiente a la notificación y no cuenta los días inhábiles ([art. 133](https://www.boe.es/buscar/act.php?id=BOE-A-2000-323#a133)).
- Son inhábiles los sábados y domingos, los festivos, del 24 de diciembre al 6 de enero y todo agosto ([art. 130.2](https://www.boe.es/buscar/act.php?id=BOE-A-2000-323#a130)).
- En las actuaciones urgentes agosto y la Navidad cuentan ([art. 131.3](https://www.boe.es/buscar/act.php?id=BOE-A-2000-323#a131)).
- Los escritos se pueden presentar hasta las 15:00 del día hábil siguiente al vencimiento ([art. 135.5](https://www.boe.es/buscar/act.php?id=BOE-A-2000-323#a135)).

Los festivos nacionales y autonómicos de 2026 y 2027 son los que publica el BOE para Andalucía, y los locales de Sevilla de 2026 los del BOJA. Los locales de 2027 se añaden desde la pantalla de festivos cuando se publiquen, y al hacerlo se recalculan los plazos abiertos.

Está hecho con Laravel 13 y Livewire 4, con las pantallas como componentes de un solo archivo y Tailwind para los estilos. La interfaz usa cinco paquetes de [Edu Lázaro](https://github.com/edulazaro), que son [Wiretables](https://github.com/edulazaro/wiretables) para los listados, [Wiremodal](https://github.com/edulazaro/wiremodal) para los formularios de alta, [Wirepicker](https://github.com/edulazaro/wirepicker) para las fechas, con los días inhábiles marcados, [Wiretoast](https://github.com/edulazaro/wiretoast) para los avisos y [Larasearch](https://github.com/edulazaro/larasearch) para los buscadores.

El tutorial completo, paso a paso, está en Neoguias: [Cómo crear un software para despachos de abogados con Laravel](https://www.neoguias.com/crear-software-despachos-abogados-laravel/).

## Cómo arrancarlo

```bash
composer install
cp .env.example .env && php artisan key:generate
php artisan migrate --seed
npm install && npm run build
php artisan serve
```

Abre `http://localhost:8000`. El seeder carga tres abogados, seis clientes, nueve expedientes con sus plazos y los festivos. Las notificaciones de ejemplo se fechan contando hacia atrás desde el día en que lo ejecutas, así que la agenda siempre tiene algo que enseñar.

El aviso de cada mañana está programado en `routes/console.php`. Para probarlo sin esperar, ejecuta el comando. Con `MAIL_MAILER=log` los correos se escriben en `storage/logs/laravel.log`:

```bash
php artisan deadlines:remind
```

Los tests usan una base de datos SQLite en memoria:

```bash
php artisan test
```

Requiere PHP 8.3 y Node 20 o superior.

## Dónde está cada cosa

- [`app/Support/JudicialCalendar.php`](app/Support/JudicialCalendar.php): el calendario judicial. Dice si un día es hábil y por qué no lo es, cuándo vence un plazo y hasta cuándo se puede presentar el escrito.
- [`app/Models/Deadline.php`](app/Models/Deadline.php): los plazos, con su estado (en plazo, vence pronto, vence hoy, día de gracia, vencido o presentado) y el recálculo cuando cambian los festivos.
- [`app/Models/Matter.php`](app/Models/Matter.php) y [`app/Models/Client.php`](app/Models/Client.php): los expedientes y los clientes.
- [`app/Livewire/Forms`](app/Livewire/Forms): los formularios de expedientes, clientes y plazos, con su validación.
- [`resources/views/pages`](resources/views/pages): las pantallas, que son la agenda, los expedientes, la ficha de un expediente, los clientes y los festivos.
- [`app/Console/Commands/RemindDeadlines.php`](app/Console/Commands/RemindDeadlines.php) y [`app/Notifications/DeadlinesDue.php`](app/Notifications/DeadlinesDue.php): el correo de cada mañana.
- [`config/firm.php`](config/firm.php): el nombre del despacho, su sede y los plazos habituales con el artículo de la LEC que los fija.
- [`database/seeders/HolidaySeeder.php`](database/seeders/HolidaySeeder.php): los festivos, con la referencia del BOE y del BOJA de donde salen.
- [`tests/Feature`](tests/Feature): el cómputo con fechas reales de 2026, los formularios, la agenda, los festivos y el correo.

## Aviso

Es un ejemplo para aprender. Calcula los plazos de la jurisdicción civil señalados en días. No tiene en cuenta los plazos por meses o años, las notificaciones electrónicas que se dan por hechas cuando pasan tres días sin abrirlas ([art. 162.2](https://www.boe.es/buscar/act.php?id=BOE-A-2000-323#a162)) ni las habilitaciones que acuerde un juzgado. Antes de fiarte de un vencimiento, compruébalo.

## Autor

Creado por [Edu Lázaro](https://edulazaro.com) para [Neoguias](https://www.neoguias.com).

## Licencia

Este ejemplo es software libre con [licencia MIT](LICENSE).
