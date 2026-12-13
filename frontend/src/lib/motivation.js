// Motivatsion so'zlar va salomlashuvlar — dashboardlar, yon panel va natija sahifalarida ishlatiladi.

export const quotes = [
  { text: 'Har bir mutaxassis bir vaqtlar boshlovchi bo‘lgan.', author: 'Helen Hayes' },
  { text: 'Ilm — eng qimmatli xazina, uni hech kim o‘g‘irlay olmaydi.', author: 'Xalq maqoli' },
  { text: 'Bugun qilgan kichik qadaming — ertangi katta g‘alabang poydevori.', author: 'EduTalim' },
  { text: 'Kod yozishni o‘rganish — fikrlashni o‘rganishdir.', author: 'Steve Jobs' },
  { text: 'Muvaffaqiyat — har kuni takrorlanadigan kichik harakatlar yig‘indisi.', author: 'Robert Collier' },
  { text: 'Xato qilishdan qo‘rqma — xato qilmagan odam hech narsa o‘rganmagan.', author: 'Albert Einstein' },
  { text: 'O‘qishdan to‘xtagan kun — o‘sishdan to‘xtagan kun.', author: 'EduTalim' },
  { text: 'Avval ishlat, keyin to‘g‘rila, so‘ng tezlashtir.', author: 'Kent Beck' },
  { text: 'Ilm olish — beshikdan to qabrgacha farzdir.', author: 'Hadis' },
  { text: 'Qiyin bo‘lsa — demak sen o‘syapsan.', author: 'EduTalim' },
  { text: 'Eng yaxshi vaqt kecha edi. Ikkinchi eng yaxshi vaqt — hozir.', author: 'Xitoy maqoli' },
  { text: 'Sabr bilan qilingan mehnat — oltindan qimmat.', author: 'Xalq maqoli' },
]

// Muvaffaqiyatga erishgan mashhur insonlarning so'zlari (o'zbekchaga tarjima).
export const wisdom = [
  { text: 'Ta’lim — dunyoni o‘zgartirish uchun eng kuchli quroldir.', author: 'Nelson Mandela', role: 'Nobel tinchlik mukofoti sovrindori' },
  { text: 'Buyuk ish qilishning yagona yo‘li — qilayotgan ishingni sevish.', author: 'Steve Jobs', role: 'Apple asoschisi' },
  { text: 'Bitta bola, bitta o‘qituvchi, bitta kitob va bitta qalam dunyoni o‘zgartira oladi.', author: 'Malala Yusufzay', role: 'Nobel tinchlik mukofoti sovrindori' },
  { text: 'Hayot velosipedga o‘xshaydi: muvozanatni saqlash uchun harakatdan to‘xtamaslik kerak.', author: 'Albert Eynshteyn', role: 'Fizik, Nobel mukofoti sovrindori' },
  { text: 'Men yengilmadim. Shunchaki ishlamaydigan 10 000 ta yo‘lni topdim.', author: 'Tomas Edison', role: 'Ixtirochi' },
  { text: 'Hayotimda qayta-qayta yutqazdim. Aynan shuning uchun muvaffaqiyatga erishdim.', author: 'Maykl Jordan', role: 'Basketbol afsonasi' },
  { text: 'Bilimga kiritilgan sarmoya eng yuqori foyda keltiradi.', author: 'Benjamin Franklin', role: 'Olim va davlat arbobi' },
  { text: 'Qanchalik sekin yurishing muhim emas, asosiysi — to‘xtamaslik.', author: 'Konfutsiy', role: 'Xitoy faylasufi' },
  { text: 'Gap arzon. Kodni ko‘rsat.', author: 'Linus Torvalds', role: 'Linux yaratuvchisi' },
  { text: 'Boshlash uchun gapirishni bas qilib, ishga kirishish kerak.', author: 'Uolt Disney', role: 'Disney asoschisi' },
  { text: 'Kuch — adolatdadir.', author: 'Amir Temur', role: 'Sohibqiron' },
  { text: 'O‘rganishdan to‘xtagan odam 20 yoshda ham, 80 yoshda ham qariydi.', author: 'Genri Ford', role: 'Ford Motor asoschisi' },
  { text: 'Ta’limning ildizi achchiq, ammo mevasi shirin.', author: 'Arastu', role: 'Yunon faylasufi' },
  { text: 'Biror narsa yetarlicha muhim bo‘lsa, imkoniyat kam bo‘lsa ham uni qilasan.', author: 'Ilon Mask', role: 'SpaceX va Tesla asoschisi' },
  { text: 'Oldinga borishning siri — boshlashdir.', author: 'Mark Tven', role: 'Yozuvchi' },
]

// Dashboard kartochkalarida ham mashhur insonlar so'zlari chiqadi.
quotes.push(...wisdom)

export const roleQuotes = {
  student: [
    'Bugun bitta mavzuni tugatsangiz — maqsadga bir qadam yaqinlashasiz! 🚀',
    '90% chegarasi — sizning kuchingizni ko‘rsatish imkoniyati. Oldinga! 💪',
    'Har bir to‘g‘ri javob — kelajakdagi kasbingizga qo‘yilgan g‘isht. 🧱',
  ],
  teacher: [
    'Siz o‘rgatgan har bir mavzu kimningdir hayotini o‘zgartiradi. ✨',
    'Yaxshi ustoz — yo‘l ko‘rsatadi, talabani o‘zi yurishga o‘rgatadi. 🧭',
    'Bugun bitta darsni yaxshilang — ertaga yuzlab talaba rahmat aytadi. 🙌',
  ],
  admin: [
    'Platforma sizning qo‘lingizda — har bir qaror minglab o‘quvchiga ta’sir qiladi. 🛡️',
    'Tartibli boshqaruv — sifatli ta’limning yarmi. ⚙️',
    'Kutilayotgan arizalarni ko‘rib chiqing — kimdir aynan sizni kutmoqda. ⏳',
  ],
}

export function greeting(name = '') {
  const h = new Date().getHours()
  const g = h < 5 ? 'Xayrli tun' : h < 12 ? 'Xayrli tong' : h < 18 ? 'Xayrli kun' : 'Xayrli kech'
  return name ? `${g}, ${name}!` : `${g}!`
}

export const pick = (list) => list[Math.floor(Math.random() * list.length)]

export const passPhrases = ['Ajoyib natija! 🎉', 'Zo‘r! Siz uddaladingiz! 🏆', 'Barakalla! Keyingi cho‘qqiga! 🚀', 'Mukammal! Shu ruhda davom eting! 🌟']
export const failPhrases = ['Yana bir oz harakat! 💪', 'Taslim bo‘lmang — keyingi urinish sizniki! 🔥', 'Har bir urinish sizni kuchliroq qiladi! 📈']
