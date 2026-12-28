<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TermsCondition extends Model
{
    protected $fillable = [
        'language',
        'title',
        'content',
        'updated_by',
    ];

    public static function seedDefaultsIfEmpty(): void
    {
        if (self::count() > 0) {
            return;
        }

        $defaults = [
            [
                'language' => 'en',
                'title' => 'Terms and Conditions',
                'content' => <<<'TEXT'
• It is mandatory to keep the room and common areas clean and tidy at all times.
• The concerned resident must provide full compensation for any damage caused to PG property.
• Prior permission from the management is mandatory before allowing any other person to use or stay in the room/bed.
• The use or possession of alcohol, narcotics, or any illegal items within the PG premises is strictly prohibited.
• Residents must not misbehave with the PG staff; treating the staff with respect at all times is mandatory.
• If a resident leaves the PG to visit home during Diwali but keeps their belongings in the room, full rent must be paid.
• Making loud noises, playing loud music, or quarreling at night is strictly prohibited. Residents must maintain peace and be considerate of the comfort of others.
• Lights and fans must be switched off when leaving the room. If a light or fan is found running, the last resident to leave the room will be held liable for the cost.
• Residents must not engage in any financial transactions with PG staff or other residents. The resident involved bears full responsibility for such transactions; the PG management accepts no liability.
• Residents are solely responsible for the safety and care of their own valuables. The PG management will not be held liable for the loss, theft, or damage of any valuable items.
• Residents must provide at least 15 days' notice before vacating the PG.
• Fighting or abusive behavior of any kind will not be tolerated within the PG.
• Residents are responsible for all items provided upon entry. All items must be returned in good condition when vacating the PG; charges will be levied for any lost or damaged items.
• No alterations to the room or installation of any additional items is permitted without the management's approval.

MEAL TIMINGS
• Breakfast: 8:00 AM to 9:00 AM
• Lunch: 12:30 PM to 2:00 PM
• Dinner: 8:30 PM to 9:30 PM
• If you arrive for a meal outside the scheduled hours, only the food available at that time will be served.
• There will be no dinner service on Sundays. Meals will not be provided at the PG on Sunday nights.

DINING & ROOM RULES
Carrying or eating snacks, meals, or any food inside the rooms is strictly prohibited.
• Breakfast, lunch, and dinner must be taken only in the Dining Area.
• Eating or having snacks inside the room is not allowed.
• Do not create disturbances, parties, or unnecessary noise in the rooms.
• All residents must maintain cleanliness and discipline in the PG.
• Violation of this rule may result in necessary action by the PG Management.

RENT — NO REFUND POLICY
• Rent must be paid on the same date each month as the date of admission to the PG. Failure to pay rent on time will result in a late fee of ₹100 for each day of delay.
• AC electricity charges must be paid based on the number of occupants in the room.
• If you provide notice to leave the PG due to an emergency, the deposit will be held for 15 days, and no refund will be issued for that period.
• If a member decides to leave the PG voluntarily—or finds the accommodation unsuitable—after paying the rent and deposit, the deposit will be refunded; however, the rent already paid will not be refunded under any circumstances.

MEMBER'S CONSENT
After reading all the rules and regulations of the PG, I accept them and agree to abide by them.
TEXT,
            ],
            [
                'language' => 'hi',
                'title' => 'पीजी के नियम एवं शर्तें',
                'content' => <<<'TEXT'
• कमरा और कॉमन एरिया हमेशा साफ-सुथरा रखना अनिवार्य है।
• पीजी की संपत्ति को नुकसान होने पर उसका पूरा मुआवज़ा संबंधित सदस्य को देना होगा।
• किसी अन्य व्यक्ति को रूम/बेड देना या रखना हो तो मैनेजमेंट की अनुमति लेना अनिवार्य है।
• पीजी में शराब, नशीले पदार्थ और किसी भी प्रकार की गैरकानूनी वस्तुओं का उपयोग या रखना सख्त मना है।
• कोई भी सदस्य पीजी स्टाफ के साथ दुर्व्यवहार (Misbehaviour) नहीं करेगा। स्टाफ के साथ हमेशा सम्मानपूर्वक व्यवहार करना अनिवार्य है।
• दिवाली के समय यदि आप घर जाने के लिए पीजी से बाहर जाते हैं और आपका सामान कमरे में ही रहता है, तो पूरा किराया देना अनिवार्य होगा।
• रात के समय तेज़ आवाज़, म्यूज़िक बजाना या झगड़ा करना सख्त मना है। पीजी में रहने वाले सभी सदस्यों को शांति एवं अन्य सदस्यों की सुविधा का ध्यान रखना अनिवार्य है।
• बाहर जाते समय कमरे की लाइट और पंखे बंद करके जाना होगा। यदि किसी कमरे में लाइट या पंखा चालू मिलता है, तो सबसे आखिरी में बाहर जाने वाले सदस्य को उसका खर्च देना होगा।
• कोई भी सदस्य पीजी स्टाफ या अन्य कमरे के सदस्यों के साथ किसी भी प्रकार की पैसों की लेन-देन नहीं करेगा। ऐसी किसी भी लेन-देन की पूरी जिम्मेदारी संबंधित सदस्य की स्वयं की होगी। पीजी मैनेजमेंट इसकी कोई जिम्मेदारी नहीं लेगा।
• पीजी में रहने वाले सभी सदस्यों की कीमती वस्तुओं की सुरक्षा और देखभाल की पूरी जिम्मेदारी सदस्य की स्वयं की होगी। कोई भी कीमती वस्तु खोने, चोरी होने या नुकसान होने पर पीजी मैनेजमेंट जिम्मेदार नहीं होगा।
• पीजी छोड़ने से कम से कम 15 दिन पहले सूचना देना अनिवार्य होगा।
• पीजी में किसी भी प्रकार का लड़ाई-झगड़ा या दुर्व्यवहार स्वीकार नहीं किया जाएगा।
• पीजी में प्रवेश के समय दी गई सभी वस्तुओं की जिम्मेदारी सदस्य की होगी। पीजी छोड़ते समय सभी वस्तुएँ सही स्थिति में वापस जमा करना अनिवार्य है। कोई वस्तु गुम या क्षतिग्रस्त होने पर उसका चार्ज लिया जाएगा।
• मैनेजमेंट की अनुमति के बिना रूम में किसी प्रकार का बदलाव या कोई सामान स्थापित नहीं किया जाएगा।

भोजन का समय
• Breakfast: 8:00 AM से 9:00 AM
• Lunch: 12:30 PM से 2:00 PM
• Dinner: 8:30 PM से 9:30 PM
• निर्धारित समय के अलावा भोजन के लिए आने पर उस समय जो भोजन उपलब्ध होगा, वही दिया जाएगा।
• हर रविवार रात के भोजन की छुट्टी रहेगी। रविवार रात पीजी में भोजन उपलब्ध नहीं कराया जाएगा।

PG का महत्वपूर्ण नियम
कमरे में नाश्ता, खाना या किसी भी प्रकार का Food लेकर जाना सख्त मना है।
• नाश्ता, लंच और डिनर केवल Dining Area में ही करना होगा।
• कमरे में बैठकर खाना या नाश्ता करना मना है।
• कमरे में मस्ती/पार्टी करके अन्य निवासियों को परेशान न करें।
• सभी निवासियों के लिए PG की स्वच्छता और अनुशासन बनाए रखना अनिवार्य है।
• नियम का उल्लंघन करने पर PG Management द्वारा आवश्यक कार्रवाई की जाएगी।

RENT (किराया) — NO REFUND POLICY
• पीजी में जिस तारीख को प्रवेश लिया गया है, उसी तारीख को किराया देना अनिवार्य होगा। किराया समय पर नहीं देने पर देरी के प्रत्येक दिन के लिए ₹100 लेट चार्ज लिया जाएगा।
• रूम में जितने Members रहेंगे, उसी के अनुसार AC Bill Payment करना होगा।
• यदि आप Emergency में पीजी छोड़ने की सूचना देते हैं, तो 15 दिनों का Deposit Hold रहेगा और उसके अनुसार कोई Refund नहीं दिया जाएगा।
• पीजी में किराया और डिपॉजिट जमा करने के बाद यदि किसी सदस्य को पीजी में रहना अनुकूल न लगे या वह अपनी इच्छा से पीजी छोड़ता है, तो डिपॉजिट वापस किया जाएगा, लेकिन जमा किया हुआ किराया किसी भी परिस्थिति में वापस नहीं किया जाएगा।

सदस्य की सहमति
पीजी के सभी नियम एवं शर्तें पढ़ने के बाद मैं इन सभी नियमों एवं शर्तों को स्वीकार करता/करती हूँ और उनका पालन करने के लिए सहमत हूँ।
TEXT,
            ],
            [
                'language' => 'gu',
                'title' => 'પીજીના નિયમો અને શરતો',
                'content' => <<<'TEXT'
• રૂમ અને કોમન એરિયા હંમેશા સ્વચ્છ અને વ્યવસ્થિત રાખવો ફરજિયાત છે.
• પીજીની મિલકતને કોઈ પણ નુકસાન થાય તો તેનું સંપૂર્ણ વળતર સંબંધિત સભ્યે ચૂકવવાનું રહેશે.
• મેનેજમેન્ટની પૂર્વ મંજૂરી વગર અન્ય કોઈ વ્યક્તિને રૂમ/બેડ વાપરવા કે રહેવા દેવાની સખત મનાઈ છે.
• પીજી પરિસરમાં દારૂ, નશીલા પદાર્થો અથવા કોઈ પણ ગેરકાયદેસર વસ્તુઓનો ઉપયોગ કે રાખવાની સખત મનાઈ છે.
• કોઈ પણ સભ્યે પીજી સ્ટાફ સાથે ગેરવર્તણૂક કરવી નહીં; સ્ટાફ સાથે હંમેશા આદરપૂર્વક વર્તન કરવું ફરજિયાત છે.
• દિવાળી દરમિયાન જો કોઈ સભ્ય ઘરે જાય અને તેમનો સામાન રૂમમાં જ રહે, તો પૂરું ભાડું ચૂકવવું ફરજિયાત રહેશે.
• રાત્રિના સમયે મોટો અવાજ કરવો, મોટેથી મ્યુઝિક વગાડવું કે ઝઘડો કરવો સખત મનાઈ છે. સભ્યોએ શાંતિ જાળવવી અને અન્ય સભ્યોની સુવિધાનું ધ્યાન રાખવું.
• રૂમની બહાર જતી વખતે લાઈટ અને પંખા બંધ કરીને જવું. જો લાઈટ કે પંખો ચાલુ જણાશે, તો રૂમમાંથી સૌથી છેલ્લે બહાર નીકળનાર સભ્ય તેનો ખર્ચ ચૂકવવા જવાબદાર રહેશે.
• સભ્યોએ પીજી સ્ટાફ અથવા અન્ય સભ્યો સાથે કોઈ પણ પ્રકારની આર્થિક લેવડદેવડ કરવી નહીં. આવા કોઈ પણ વ્યવહારની સંપૂર્ણ જવાબદારી સંબંધિત સભ્યની રહેશે; પીજી મેનેજમેન્ટની કોઈ જવાબદારી રહેશે નહીં.
• સભ્યોએ પોતાની કીમતી વસ્તુઓની સુરક્ષા અને સંભાળની જવાબદારી પોતે જ લેવાની રહેશે. કોઈ પણ કીમતી વસ્તુ ખોવાઈ જાય, ચોરાઈ જાય કે નુકસાન થાય તો પીજી મેનેજમેન્ટ જવાબદાર રહેશે નહીં.
• પીજી ખાલી કરતા પહેલાં ઓછામાં ઓછા 15 દિવસ અગાઉ જાણ કરવી ફરજિયાત છે.
• પીજીમાં કોઈ પણ પ્રકારની મારામારી કે અપમાનજનક વર્તન ચલાવી લેવામાં આવશે નહીં.
• પ્રવેશ સમયે આપવામાં આવેલી તમામ વસ્તુઓની જવાબદારી સભ્યની રહેશે. પીજી ખાલી કરતી વખતે તમામ વસ્તુઓ સારી સ્થિતિમાં પરત કરવાની રહેશે; કોઈ વસ્તુ ખોવાઈ કે તૂટી ગઈ હશે તો તેનો ચાર્જ વસૂલવામાં આવશે.
• મેનેજમેન્ટની મંજૂરી વગર રૂમમાં કોઈ પણ ફેરફાર કરવો કે વધારાની વસ્તુઓ લગાવવી નહીં.

ભોજનનો સમય
• નાસ્તો (Breakfast): સવારે 8:00 થી 9:00
• બપોરનું ભોજન (Lunch): બપોરે 12:30 થી 2:00
• રાત્રિનું ભોજન (Dinner): રાત્રે 8:30 થી 9:30
• નિર્ધારિત સમય સિવાય ભોજન માટે આવનારને તે સમયે જે ભોજન ઉપલબ્ધ હશે તે જ આપવામાં આવશે.
• દર રવિવારે રાત્રિના ભોજનની રજા રહેશે. રવિવારે રાત્રે પીજીમાં ભોજન ઉપલબ્ધ રહેશે નહીં.

ડાઇનિંગ અને રૂમના મહત્વના નિયમો
રૂમમાં નાસ્તો, ભોજન કે કોઈ પણ પ્રકારનો ખાદ્ય પદાર્થ લઈ જવો કે ખાવો સખત મનાઈ છે.
• નાસ્તો, બપોરનું અને રાત્રિનું ભોજન માત્ર ડાઇનિંગ એરિયામાં જ લેવાનું રહેશે.
• રૂમમાં બેસીને ખાવા કે નાસ્તો કરવાની મંજૂરી નથી.
• રૂમમાં ઘોંઘાટ, પાર્ટી કે બિનજરૂરી અવાજ કરીને અન્ય સભ્યોને પરેશાન કરવા નહીં.
• તમામ સભ્યોએ પીજીમાં સ્વચ્છતા અને શિસ્ત જાળવવી ફરજિયાત છે.
• આ નિયમનું ઉલ્લંઘન કરવા પર પીજી મેનેજમેન્ટ દ્વારા જરૂરી કાર્યવાહી કરવામાં આવશે.

ભાડું — નો રિફંડ પોલિસી (RENT — NO REFUND POLICY)
• પીજીમાં જે તારીખે પ્રવેશ લીધો હોય, દર મહિને તે જ તારીખે ભાડું ચૂકવવું ફરજિયાત છે. સમયસર ભાડું ન ચૂકવવા પર વિલંબના પ્રતિ દિવસ ₹100 લેટ ફી લેવામાં આવશે.
• રૂમમાં જેટલા સભ્યો રહેતા હશે તે મુજબ AC વીજળી બિલની ચુકવણી કરવાની રહેશે.
• જો તમે ઈમરજન્સીના કારણે પીજી છોડવાની જાણ કરો છો, તો 15 દિવસ માટે ડિપોઝિટ હોલ્ડ રાખવામાં આવશે અને તે સમયગાળાનું કોઈ રિફંડ આપવામાં આવશે નહીં.
• ભાડું અને ડિપોઝિટ જમા કરાવ્યા બાદ જો કોઈ સભ્ય સ્વેચ્છાએ પીજી છોડે અથવા રહેવાની વ્યવસ્થા અનુકૂળ ન લાગે, તો ડિપોઝિટ પરત કરવામાં આવશે; પરંતુ ચૂકવેલું ભાડું કોઈ પણ સંજોગોમાં પરત કરવામાં આવશે નહીં.

સભ્યની સંમતિ
પીજીના તમામ નિયમો અને શરતો વાંચ્યા પછી હું તે બધાનો સ્વીકાર કરું છું અને તેનું પાલન કરવા સંમત થાઉં છું.
TEXT,
            ],
        ];

        foreach ($defaults as $row) {
            self::create($row);
        }
    }
}
