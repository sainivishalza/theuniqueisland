<?php

use Spatie\LaravelSettings\Migrations\SettingsMigration;

return new class extends SettingsMigration
{
    public function up(): void
    {
        $this->migrator->update('site.mail_templates', function ($saved): array {
            $templates = json_decode((string) json_encode($saved), true);
            foreach ([0 => 'first', 1 => 'followup'] as $n => $key) {
                if (isset($templates[$n])) {
                    $templates[$n]['key'] = $key;
                }
            }
            foreach ($templates as &$template) {
                if (($template['use'] ?? null) === 'monthly') {
                    $template['key'] = 'monthly';
                }
            }
            unset($template);

            return array_merge($templates, [
                ['name' => 'First contact (es)', 'subject' => 'Sus anuncios de islas en The Unique Island', 'body' => 'Hola {name}:

Dirijo The Unique Island, un mercado de compra y alquiler de islas privadas. Hemos publicado anuncios de islas que ofrece {company}, con los datos redactados por nosotros.

Nos gustaría colaborar y enviarle las consultas de compradores. ¿Podemos mantener estos anuncios? Si no los quiere, respóndanos y los retiraremos en 48 horas.

{permission_link}

{sender}
The Unique Island
https://www.theuniqueisland.com
info@theuniqueisland.com', 'with_islands' => true, 'language' => 'es', 'key' => 'first'],
                ['name' => 'Follow up (es)', 'subject' => 'Seguimiento: sus anuncios de islas', 'body' => 'Hola {name}:

Le escribí hace unos días sobre sus anuncios en The Unique Island. Indíquenos si podemos mantenerlos o si prefiere que los retiremos.

{permission_link}

{sender}
The Unique Island
https://www.theuniqueisland.com
info@theuniqueisland.com', 'with_islands' => true, 'language' => 'es', 'key' => 'followup'],
                ['name' => 'Monthly check (es)', 'subject' => '¿Siguen disponibles sus islas?', 'body' => 'Hola {name}:

Revisión mensual: confirme que las islas siguientes siguen disponibles a los precios indicados, o díganos qué ha cambiado.

{permission_link}

{sender}
The Unique Island
https://www.theuniqueisland.com
info@theuniqueisland.com', 'with_islands' => true, 'language' => 'es', 'key' => 'monthly'],
                ['name' => 'First contact (fr)', 'subject' => 'Vos annonces d’îles sur The Unique Island', 'body' => 'Bonjour {name},

Je dirige The Unique Island, une place de marché pour acheter et louer des îles privées. Nous avons publié des annonces d’îles proposées par {company}, avec des textes rédigés par nos soins.

Nous aimerions travailler avec vous et vous transmettre les demandes d’acheteurs. Pouvons-nous conserver ces annonces ? Sinon, répondez-nous et nous les retirerons sous 48 heures.

{permission_link}

{sender}
The Unique Island
https://www.theuniqueisland.com
info@theuniqueisland.com', 'with_islands' => true, 'language' => 'fr', 'key' => 'first'],
                ['name' => 'Follow up (fr)', 'subject' => 'Relance : vos annonces d’îles', 'body' => 'Bonjour {name},

Je vous ai écrit il y a quelques jours au sujet de vos annonces sur The Unique Island. Dites-nous si nous pouvons les conserver ou si vous préférez leur retrait.

{permission_link}

{sender}
The Unique Island
https://www.theuniqueisland.com
info@theuniqueisland.com', 'with_islands' => true, 'language' => 'fr', 'key' => 'followup'],
                ['name' => 'Monthly check (fr)', 'subject' => 'Vos îles sont-elles toujours disponibles ?', 'body' => 'Bonjour {name},

Vérification mensuelle : confirmez que les îles ci-dessous sont toujours disponibles aux prix indiqués, ou dites-nous ce qui a changé.

{permission_link}

{sender}
The Unique Island
https://www.theuniqueisland.com
info@theuniqueisland.com', 'with_islands' => true, 'language' => 'fr', 'key' => 'monthly'],
                ['name' => 'First contact (fil)', 'subject' => 'Ang inyong mga listing ng isla sa The Unique Island', 'body' => 'Kumusta {name},

Pinapatakbo ko ang The Unique Island, pamilihan para sa pagbili at pag-upa ng pribadong isla. Naglagay kami ng listing ng mga islang iniaalok ng {company}, sa sarili naming salita.

Nais naming makipagtulungan at ipadala sa inyo ang mga tanong ng mamimili. Maaari ba naming panatilihin ang mga listing? Kung hindi, sumagot lang at aalisin namin sa loob ng 48 oras.

{permission_link}

{sender}
The Unique Island
https://www.theuniqueisland.com
info@theuniqueisland.com', 'with_islands' => true, 'language' => 'fil', 'key' => 'first'],
                ['name' => 'Follow up (fil)', 'subject' => 'Pagsubaybay: ang inyong mga listing', 'body' => 'Kumusta {name},

Sumulat ako ilang araw na ang nakalipas tungkol sa inyong mga listing. Sabihin po kung maaari naming panatilihin o dapat alisin.

{permission_link}

{sender}
The Unique Island
https://www.theuniqueisland.com
info@theuniqueisland.com', 'with_islands' => true, 'language' => 'fil', 'key' => 'followup'],
                ['name' => 'Monthly check (fil)', 'subject' => 'Available pa ba ang inyong mga isla?', 'body' => 'Kumusta {name},

Buwanang pagsusuri: kumpirmahin po na available pa ang mga isla sa ibaba sa nakasaad na presyo, o sabihin kung ano ang nagbago.

{permission_link}

{sender}
The Unique Island
https://www.theuniqueisland.com
info@theuniqueisland.com', 'with_islands' => true, 'language' => 'fil', 'key' => 'monthly'],
                ['name' => 'First contact (zh)', 'subject' => '您在 The Unique Island 上的岛屿房源', 'body' => '{name} 您好：

我经营 The Unique Island，一个私人岛屿买卖与租赁平台。我们用自己的文字发布了 {company} 在售的岛屿房源。

希望与您合作，并把买家咨询转给您。我们可以保留这些房源吗？如不同意，请回复，我们将在48小时内下架。

{permission_link}

{sender}
The Unique Island
https://www.theuniqueisland.com
info@theuniqueisland.com', 'with_islands' => true, 'language' => 'zh', 'key' => 'first'],
                ['name' => 'Follow up (zh)', 'subject' => '跟进：您的岛屿房源', 'body' => '{name} 您好：

几天前我就您的岛屿房源给您写过信。请告知我们是否可以保留，或需要下架。

{permission_link}

{sender}
The Unique Island
https://www.theuniqueisland.com
info@theuniqueisland.com', 'with_islands' => true, 'language' => 'zh', 'key' => 'followup'],
                ['name' => 'Monthly check (zh)', 'subject' => '您的岛屿是否仍在售？', 'body' => '{name} 您好：

每月例行确认：请确认下列岛屿仍按所列价格出售或出租，或告知有何变化。

{permission_link}

{sender}
The Unique Island
https://www.theuniqueisland.com
info@theuniqueisland.com', 'with_islands' => true, 'language' => 'zh', 'key' => 'monthly'],
                ['name' => 'First contact (ar)', 'subject' => 'إعلانات جزركم على The Unique Island', 'body' => 'مرحباً {name}،

أدير The Unique Island، وهو سوق لشراء الجزر الخاصة وتأجيرها. نشرنا إعلانات للجزر التي تعرضها {company} بنصوص كتبناها بأنفسنا.

يسعدنا التعاون معكم وإرسال استفسارات المشترين إليكم. هل يمكننا إبقاء هذه الإعلانات؟ إن لم ترغبوا، فأجيبوا وسنزيلها خلال 48 ساعة.

{permission_link}

{sender}
The Unique Island
https://www.theuniqueisland.com
info@theuniqueisland.com', 'with_islands' => true, 'language' => 'ar', 'key' => 'first'],
                ['name' => 'Follow up (ar)', 'subject' => 'متابعة: إعلانات جزركم', 'body' => 'مرحباً {name}،

كتبت إليكم قبل أيام بشأن إعلانات جزركم. أخبرونا إن كان بإمكاننا إبقاؤها أو إن كنتم تفضلون إزالتها.

{permission_link}

{sender}
The Unique Island
https://www.theuniqueisland.com
info@theuniqueisland.com', 'with_islands' => true, 'language' => 'ar', 'key' => 'followup'],
                ['name' => 'Monthly check (ar)', 'subject' => 'هل جزركم ما زالت متاحة؟', 'body' => 'مرحباً {name}،

تحقق شهري: يرجى تأكيد أن الجزر أدناه ما زالت متاحة بالأسعار المذكورة، أو إبلاغنا بما تغير.

{permission_link}

{sender}
The Unique Island
https://www.theuniqueisland.com
info@theuniqueisland.com', 'with_islands' => true, 'language' => 'ar', 'key' => 'monthly'],
            ]);
        });
    }
};
