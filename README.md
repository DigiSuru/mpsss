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
