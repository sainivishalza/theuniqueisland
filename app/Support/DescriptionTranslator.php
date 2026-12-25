<?php

namespace App\Support;

use App\Models\Island;
use Illuminate\Support\Collection;

/** Listing descriptions in es, fr, fil, zh and ar, built only from each listing's own stored facts. Never overwrites a text that exists. */
class DescriptionTranslator
{
    private const T = [
        'es' => ['intro' => ':name es una isla privada en :country, :kind.', 'sale' => 'en venta', 'rent' => 'en alquiler', 'both' => 'en venta y alquiler', 'area' => 'Tiene una superficie aproximada de :area hectáreas.', 'price' => 'El precio pedido es :price.', 'night' => 'El alquiler cuesta desde :price por noche.', 'region' => 'Ubicación: :region.', 'own' => 'Tipo de propiedad anunciado: :own.', 'city' => 'La localidad importante más cercana en nuestros datos es :city, a unos :km km en línea recta.', 'airport' => 'El aeropuerto con vuelos regulares más cercano es :airport, a unos :km km.', 'bigger' => 'Por superficie es una de las mayores de las :n islas que anunciamos en :country.', 'smaller' => 'Por superficie es una de las menores de las :n islas que anunciamos en :country.', 'mid' => 'Por superficie está en la media de las :n islas que anunciamos en :country.', 'end' => 'Antes de pagar, pida los documentos de propiedad, pregunte por el acceso, el agua y la electricidad, y consulte a un abogado local independiente.', 'own_values' => ['freehold' => 'propiedad plena', 'leasehold' => 'arrendamiento', 'lease' => 'arrendamiento', 'concession' => 'concesión']],
        'fr' => ['intro' => ':name est une île privée (:country), :kind.', 'sale' => 'à vendre', 'rent' => 'à louer', 'both' => 'à vendre et à louer', 'area' => 'Sa superficie est d’environ :area hectares.', 'price' => 'Le prix demandé est de :price.', 'night' => 'La location commence à :price par nuit.', 'region' => 'Emplacement : :region.', 'own' => 'Type de propriété annoncé : :own.', 'city' => 'La ville importante la plus proche dans nos données est :city, à environ :km km à vol d’oiseau.', 'airport' => 'L’aéroport desservi le plus proche est :airport, à environ :km km.', 'bigger' => 'Par sa surface, elle compte parmi les plus grandes des :n îles que nous listons (:country).', 'smaller' => 'Par sa surface, elle compte parmi les plus petites des :n îles que nous listons (:country).', 'mid' => 'Par sa surface, elle se situe dans la moyenne des :n îles que nous listons (:country).', 'end' => 'Avant tout paiement, demandez les titres, renseignez-vous sur l’accès, l’eau et l’électricité, et consultez un avocat local indépendant.', 'own_values' => ['freehold' => 'pleine propriété', 'leasehold' => 'bail', 'lease' => 'bail', 'concession' => 'concession']],
        'fil' => ['intro' => 'Ang :name ay pribadong isla sa :country, :kind.', 'sale' => 'ibinebenta', 'rent' => 'pinauupahan', 'both' => 'ibinebenta at pinauupahan', 'area' => 'May lawak itong humigit-kumulang :area ektarya.', 'price' => 'Ang hinihinging presyo ay :price.', 'night' => 'Ang upa ay mula :price bawat gabi.', 'region' => 'Lokasyon: :region.', 'own' => 'Uri ng pagmamay-ari ayon sa listing: :own.', 'city' => 'Ang pinakamalapit na malaking bayan sa aming tala ay :city, mga :km km sa tuwid na linya.', 'airport' => 'Ang pinakamalapit na paliparang may regular na biyahe ay :airport, mga :km km.', 'bigger' => 'Sa lawak, isa ito sa pinakamalaki sa :n islang nakalista namin sa :country.', 'smaller' => 'Sa lawak, isa ito sa pinakamaliit sa :n islang nakalista namin sa :country.', 'mid' => 'Sa lawak, nasa gitna ito ng :n islang nakalista namin sa :country.', 'end' => 'Bago magbayad, hingin ang mga dokumento ng titulo, itanong ang daan, tubig at kuryente, at kumonsulta sa independiyenteng lokal na abogado.', 'own_values' => ['freehold' => 'freehold', 'leasehold' => 'upa', 'lease' => 'upa', 'concession' => 'konsesyon']],
        'zh' => ['intro' => ':name 是位于:country的私人岛屿，:kind。', 'sale' => '现正出售', 'rent' => '现可租赁', 'both' => '可售可租', 'area' => '面积约 :area 公顷。', 'price' => '要价为 :price。', 'night' => '租金每晚 :price 起。', 'region' => '位置：:region。', 'own' => '房源标注的产权类型：:own。', 'city' => '据我们的资料，最近的较大城镇是 :city，直线距离约 :km 公里。', 'airport' => '最近的有定期航班的机场是 :airport，约 :km 公里。', 'bigger' => '按面积计，它是我们在:country列出的 :n 座岛屿中较大的一座。', 'smaller' => '按面积计，它是我们在:country列出的 :n 座岛屿中较小的一座。', 'mid' => '按面积计，它在我们于:country列出的 :n 座岛屿中处于中等。', 'end' => '付款前请索取产权文件，询问通行、用水和供电情况，并咨询独立的当地律师。', 'own_values' => ['freehold' => '永久产权', 'leasehold' => '租赁权', 'lease' => '租赁权', 'concession' => '特许权']],
        'ar' => ['intro' => ':name جزيرة خاصة في :country، :kind.', 'sale' => 'معروضة للبيع', 'rent' => 'معروضة للإيجار', 'both' => 'معروضة للبيع والإيجار', 'area' => 'تبلغ مساحتها نحو :area هكتار.', 'price' => 'السعر المطلوب :price.', 'night' => 'يبدأ الإيجار من :price لليلة.', 'region' => 'الموقع: :region.', 'own' => 'نوع الملكية المذكور في الإعلان: :own.', 'city' => 'أقرب بلدة كبيرة في بياناتنا هي :city، على بعد نحو :km كم في خط مستقيم.', 'airport' => 'أقرب مطار برحلات منتظمة هو :airport، على بعد نحو :km كم.', 'bigger' => 'من حيث المساحة هي من أكبر الجزر الـ:n المدرجة لدينا في :country.', 'smaller' => 'من حيث المساحة هي من أصغر الجزر الـ:n المدرجة لدينا في :country.', 'mid' => 'من حيث المساحة تقع في الوسط بين الجزر الـ:n المدرجة لدينا في :country.', 'end' => 'قبل أي دفعة، اطلب مستندات الملكية، واسأل عن طريق الوصول والماء والكهرباء، واستشر محامياً محلياً مستقلاً.', 'own_values' => ['freehold' => 'ملكية حرة', 'leasehold' => 'إيجار طويل', 'lease' => 'إيجار طويل', 'concession' => 'امتياز']],
        'ru' => ['intro' => ':name — частный остров в стране :country, :kind.', 'sale' => 'продаётся', 'rent' => 'сдаётся в аренду', 'both' => 'продаётся и сдаётся в аренду', 'area' => 'Площадь — около :area га.', 'price' => 'Запрашиваемая цена: :price.', 'night' => 'Аренда от :price за ночь.', 'region' => 'Расположение: :region.', 'own' => 'Форма собственности по объявлению: :own.', 'city' => 'Ближайший крупный город в наших данных — :city, примерно в :km км по прямой.', 'airport' => 'Ближайший аэропорт с регулярными рейсами — :airport, примерно в :km км.', 'bigger' => 'По площади это один из крупнейших среди :n островов, которые мы показываем в стране :country.', 'smaller' => 'По площади это один из самых маленьких среди :n островов, которые мы показываем в стране :country.', 'mid' => 'По площади он находится в середине списка из :n островов, которые мы показываем в стране :country.', 'end' => 'Прежде чем платить, запросите документы о праве собственности, уточните доступ, воду и электричество и проконсультируйтесь с независимым местным юристом.', 'own_values' => ['freehold' => 'полная собственность', 'leasehold' => 'аренда', 'lease' => 'аренда', 'concession' => 'концессия']],
        'hi' => ['intro' => ':name, :country में एक निजी द्वीप है, जो :kind है।', 'sale' => 'बिक्री के लिए', 'rent' => 'किराए के लिए', 'both' => 'बिक्री और किराए दोनों के लिए', 'area' => 'इसका क्षेत्रफल लगभग :area हेक्टेयर है।', 'price' => 'मांगी गई कीमत :price है।', 'night' => 'किराया :price प्रति रात से शुरू है।', 'region' => 'स्थान: :region।', 'own' => 'विज्ञापन में बताया गया स्वामित्व: :own।', 'city' => 'हमारे आंकड़ों में सबसे नज़दीकी बड़ा शहर :city है, सीधी रेखा में लगभग :km किमी दूर।', 'airport' => 'नियमित उड़ानों वाला सबसे नज़दीकी हवाई अड्डा :airport है, लगभग :km किमी दूर।', 'bigger' => 'क्षेत्रफल के हिसाब से यह :country में हमारे :n द्वीपों में सबसे बड़े द्वीपों में से एक है।', 'smaller' => 'क्षेत्रफल के हिसाब से यह :country में हमारे :n द्वीपों में सबसे छोटे द्वीपों में से एक है।', 'mid' => 'क्षेत्रफल के हिसाब से यह :country में हमारे :n द्वीपों के बीच में आता है।', 'end' => 'कोई भी भुगतान करने से पहले स्वामित्व के दस्तावेज़ मांगें, पहुंच, पानी और बिजली के बारे में पूछें, और किसी स्वतंत्र स्थानीय वकील से सलाह लें।', 'own_values' => ['freehold' => 'पूर्ण स्वामित्व', 'leasehold' => 'पट्टा', 'lease' => 'पट्टा', 'concession' => 'रियायत']],
        'de' => ['intro' => ':name ist eine Privatinsel in :country, :kind.', 'sale' => 'zu verkaufen', 'rent' => 'zu vermieten', 'both' => 'zu verkaufen und zu vermieten', 'area' => 'Die Fläche beträgt etwa :area Hektar.', 'price' => 'Der Angebotspreis beträgt :price.', 'night' => 'Die Miete beginnt bei :price pro Nacht.', 'region' => 'Lage: :region.', 'own' => 'Angegebene Eigentumsform: :own.', 'city' => 'Der nächste größere Ort in unseren Daten ist :city, etwa :km km Luftlinie entfernt.', 'airport' => 'Der nächste Flughafen mit Linienflügen ist :airport, etwa :km km entfernt.', 'bigger' => 'Nach Fläche gehört sie zu den größten der :n Inseln, die wir in :country zeigen.', 'smaller' => 'Nach Fläche gehört sie zu den kleinsten der :n Inseln, die wir in :country zeigen.', 'mid' => 'Nach Fläche liegt sie im Mittelfeld der :n Inseln, die wir in :country zeigen.', 'end' => 'Bevor Sie zahlen: Fordern Sie die Eigentumsunterlagen an, fragen Sie nach Zugang, Wasser und Strom und lassen Sie sich von einem unabhängigen Anwalt vor Ort beraten.', 'own_values' => ['freehold' => 'volles Eigentum', 'leasehold' => 'Pacht', 'lease' => 'Pacht', 'concession' => 'Konzession']],
        'pt' => ['intro' => ':name é uma ilha privada em :country, :kind.', 'sale' => 'à venda', 'rent' => 'para alugar', 'both' => 'à venda e para alugar', 'area' => 'Tem cerca de :area hectares.', 'price' => 'O preço pedido é :price.', 'night' => 'O aluguel começa em :price por noite.', 'region' => 'Localização: :region.', 'own' => 'Tipo de propriedade anunciado: :own.', 'city' => 'A cidade importante mais próxima nos nossos dados é :city, a cerca de :km km em linha reta.', 'airport' => 'O aeroporto com voos regulares mais próximo é :airport, a cerca de :km km.', 'bigger' => 'Em área, é uma das maiores das :n ilhas que mostramos em :country.', 'smaller' => 'Em área, é uma das menores das :n ilhas que mostramos em :country.', 'mid' => 'Em área, fica no meio das :n ilhas que mostramos em :country.', 'end' => 'Antes de pagar, peça os documentos de propriedade, pergunte sobre acesso, água e eletricidade e consulte um advogado local independente.', 'own_values' => ['freehold' => 'propriedade plena', 'leasehold' => 'arrendamento', 'lease' => 'arrendamento', 'concession' => 'concessão']],
        'it' => ['intro' => ':name è un\'isola privata in :country, :kind.', 'sale' => 'in vendita', 'rent' => 'in affitto', 'both' => 'in vendita e in affitto', 'area' => 'Ha una superficie di circa :area ettari.', 'price' => 'Il prezzo richiesto è :price.', 'night' => 'L\'affitto parte da :price a notte.', 'region' => 'Posizione: :region.', 'own' => 'Tipo di proprietà dichiarato: :own.', 'city' => 'La località importante più vicina nei nostri dati è :city, a circa :km km in linea d\'aria.', 'airport' => 'L\'aeroporto con voli di linea più vicino è :airport, a circa :km km.', 'bigger' => 'Per superficie è una delle più grandi tra le :n isole che mostriamo in :country.', 'smaller' => 'Per superficie è una delle più piccole tra le :n isole che mostriamo in :country.', 'mid' => 'Per superficie è nella media delle :n isole che mostriamo in :country.', 'end' => 'Prima di pagare, chiedi i documenti di proprietà, informati su accesso, acqua ed elettricità e consulta un avvocato locale indipendente.', 'own_values' => ['freehold' => 'piena proprietà', 'leasehold' => 'locazione', 'lease' => 'locazione', 'concession' => 'concessione']],
    ];

    /** @param Collection<int, Island> $peers live listings in the same country, used for the size comparison */
    public static function text(Island $island, string $locale, Collection $peers): string
    {
        $t = self::T[$locale];
        $country = \Locale::getDisplayRegion('-'.$island->country_code, $locale);
        $fill = fn (string $key, array $values = []) => strtr($t[$key], collect($values + ['country' => $country])->mapWithKeys(fn ($v, $k) => [':'.$k => $v])->all());
        $number = fn ($v) => rtrim(rtrim(number_format((float) $v, 2), '0'), '.');
        $first = [$fill('intro', ['name' => $island->getTranslation('title', 'en'), 'kind' => $t[in_array($island->listing_type, ['sale', 'rent', 'both'], true) ? $island->listing_type : 'sale']])];
        if ($island->area_ha > 0) {
            $first[] = $fill('area', ['area' => $number($island->area_ha)]);
        }
        if ($island->sale_price > 0) {
            $first[] = $fill('price', ['price' => $island->sale_currency.' '.number_format((float) $island->sale_price)]);
        }
        if ($island->rent_price_night > 0) {
            $first[] = $fill('night', ['price' => $island->rent_currency.' '.number_format((float) $island->rent_price_night)]);
        }
        if ($island->region) {
            $first[] = $fill('region', ['region' => $island->region]);
        }
        if (isset($t['own_values'][$island->ownership_type])) {
            $first[] = $fill('own', ['own' => $t['own_values'][$island->ownership_type]]);
        }
        $facts = [];
        if ($island->nearest_city && $island->distance_to_city_km !== null) {
            $facts[] = $fill('city', ['city' => $island->nearest_city, 'km' => (string) max(1, round((float) $island->distance_to_city_km))]);
        }
        if ($island->nearest_airport && $island->airport_distance_km !== null) {
            $facts[] = $fill('airport', ['airport' => $island->nearest_airport, 'km' => (string) max(1, round((float) $island->airport_distance_km))]);
        }
        $sized = $peers->filter(fn ($p) => $p->area_ha > 0);
        if ($island->area_ha > 0 && $sized->count() >= 5) {
            $share = $sized->filter(fn ($p) => (float) $p->area_ha < (float) $island->area_ha)->count() / $sized->count();
            $facts[] = $fill($share >= 0.66 ? 'bigger' : ($share <= 0.33 ? 'smaller' : 'mid'), ['n' => (string) $sized->count()]);
        }
        $facts[] = $t['end'];
        $glue = $locale === 'zh' ? '' : ' ';

        return implode($glue, $first)."\n\n".implode($glue, $facts);
    }

    /** Adds whatever languages are missing on live listings; returns how many listings changed. */
    public static function fillMissing(): int
    {
        $all = Island::live()->get();
        $byCountry = $all->groupBy('country_code');
        $changed = 0;
        foreach ($all as $island) {
            $have = array_keys($island->getTranslations('description'));
            if ($missing = array_diff(array_keys(self::T), $have)) {
                foreach ($missing as $locale) {
                    $island->setTranslation('description', $locale, self::text($island, $locale, $byCountry[$island->country_code]));
                }
                $island->save();
                $changed++;
            }
        }

        return $changed;
    }
}
