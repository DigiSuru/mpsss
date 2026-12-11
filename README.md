# School Marks System (PHP / MySQL)

Google Sheet wale marks register ka permanent PHP/MySQL version — wahi formatting,
har class par automatic, total/%/grade/rank khud calculate.

## Design

- **Classes** (LKG–12th seed ready), har class ke **apne subjects** (Setup se tick karo)
- **Exams** (1st Unit, 2nd Unit, Half Yearly, 3rd Unit, Annual seed ready),
  har exam me subject-wise **max marks** (Unit = 10, Half Yearly = 100 jaise)
- **Students** ek baar add (bulk paste: `RollNo, Name, Father Name`) — har exam me wahi list
- **Marks Entry** sheet jaisi grid: Tab se aage badho, absent ke liye `-`,
  max se zyada value laal + save block
- **Result Register** formatted print view (A4 landscape): subject marks, Total,
  %, Grade, Rank, Pass/Fail — har class ki same formatting, kuch manually nahi lagana
- **Excel (CSV) export** ek click me
- Grade bands aur pass % `config.php` se badal sakte ho

## Setup (hosting par)

1. phpMyAdmin me naya database banao: `marks_system`
2. `database.sql` import karo
3. `config.php` me DB name/user/password daalo, school ka naam check karo
4. Poora folder hosting par upload karo (jaise `public_html/marks/`)
5. Browser me kholo → login: **admin / admin123** (pehle login ke baad password badal lena —
   abhi ke liye database me `users` table se naya bcrypt hash daalna hoga)
6. Setup page: har class ke subjects tick karo → exam ke max marks daalo →
   students bulk paste karo → Marks Entry shuru

## Files

| File | Kaam |
|---|---|
| `database.sql` | Schema + seed (classes/subjects/exams) |
| `config.php` | DB + school naam + grade bands |
| `index.php` | Dashboard |
| `setup.php` | Class/Subject/Exam/Students setup |
| `marks_entry.php` | Marks bharne ki grid |
| `register.php` | Formatted result register + print |
| `export.php` | Excel (CSV) download |
| `assets/style.css` | Register formatting theme (colors yahan se) |

## Aage add ho sakta hai

- Student-wise printable marksheet (photo ke saath)
- All-exams combined annual result (unit + half yearly + annual weightage)
- Sheet se purana data import (CSV upload)
- Teacher-wise login (har teacher sirf apni class)


## Hosting: Frontend Vercel par, Backend + MySQL MilesWeb par

System ab do hisso me bant gaya hai:
- **frontend/** — sirf HTML/CSS/JS. Ye **Vercel** par jayega.
- **api/** + baaki PHP files — ye **MilesWeb** par jayenge, MySQL bhi wahi.
  (MilesWeb par purane PHP pages bhi chalte rahenge — backup ke tor par.)

### Step 1: MilesWeb (backend)
1. cPanel me MySQL database + user banao, user ko database par All Privileges do.
2. phpMyAdmin me **database.sql** import karo.
   (Purana database hai to migration-v2.sql aur migration-v3.sql chalao.)
3. File Manager / FTP se poora project upload karo (jaise `public_html/marks-system/`).
4. **config.php** me DB_HOST (aam tor par `localhost`), DB_NAME, DB_USER, DB_PASS dalo.
5. **api/_common.php** me `FRONTEND_ORIGIN` me apna Vercel domain dalo
   (jaise `https://mpsss.dpdns.org`) — live par `*` mat rakho.
6. Test: browser me `https://tumhara-domain/marks-system/api/bootstrap.php` kholo —
   `{"error":"Login chahiye."}` aaya matlab API chal rahi hai.

### Step 2: Vercel (frontend)
1. **frontend/config.js** me `API_BASE` me MilesWeb API ka pura address dalo,
   jaise `https://tumhara-domain/marks-system/api`.
2. Vercel par naya project banao:
   - GitHub repo **DigiSuru/mpsss** connect karo aur **Root Directory = `frontend`** set karo, ya
   - `frontend/` folder ko drag-drop / CLI se deploy karo.
3. Deploy ke baad apna domain (jaise mpsss.dpdns.org) Vercel project me add karo
   aur DNS Vercel ke bataye record se point karo.

### Dhyaan do
- MilesWeb par **SSL (https)** zaroor on rakho — Vercel https se http API call block ho jayegi.
- Login token 30 din chalta hai; password reset par purane token band ho jate hain.
- Default admin password (`admin123`) pehle login ke baad turant badlo.
