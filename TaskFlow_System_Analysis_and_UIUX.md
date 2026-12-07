# TaskFlow --- Dokumen Analisis, Perancangan Sistem, dan UI/UX

> **Status dokumen:** Draft perancangan lengkap untuk MVP\
> **Platform:** Web\
> **Stack sasaran:** Laravel, MySQL, Blade, Tailwind CSS, Eloquent ORM\
> **Tujuan:** Menjadi acuan kebutuhan, alur proses, struktur data,
> diagram UML, rancangan dashboard, serta implementasi bertahap sebelum
> mulai coding.

------------------------------------------------------------------------

## 1. Ringkasan Proyek

**TaskFlow** adalah aplikasi manajemen proyek dan tugas berbasis web.
Pengguna dapat membuat proyek, mengundang pengguna lain, membentuk *Work
Section*, membagikan tanggung jawab, mengelola tugas, mengirim hasil
pekerjaan beserta bukti PNG, dan meminta persetujuan Owner sebelum tugas
dinyatakan selesai.

TaskFlow menggunakan model akun setara: tidak ada peran global
Admin/Member. Peran pengguna ditentukan oleh hubungannya dengan proyek.
Satu pengguna dapat menjadi Owner pada proyek yang dibuatnya dan menjadi
anggota pada proyek lain.

### 1.1 Tujuan sistem

1.  Memusatkan pengelolaan proyek, bagian pekerjaan, tugas, tenggat, dan
    hasil kerja.
2.  Memudahkan pembagian tugas kepada beberapa anggota tim.
3.  Memberikan pemantauan progres untuk Owner.
4.  Menyediakan dashboard personal lintas proyek untuk setiap pengguna.
5.  Menyimpan riwayat pengajuan dan keputusan review.
6.  Mengurangi penyimpanan file dengan menghapus file bukti setelah
    disetujui dan ditangani Owner.

### 1.2 Istilah penting

  -----------------------------------------------------------------------
  Istilah                             Definisi
  ----------------------------------- -----------------------------------
  User                                Akun pengguna TaskFlow.

  Public User ID                      ID unik yang dapat dibagikan untuk
                                      pencarian undangan. Bukan primary
                                      key database.

  Project                             Ruang kerja utama yang memiliki
                                      Owner, anggota, bagian pekerjaan,
                                      dan tenggat.

  Owner                               Pembuat/pemilik proyek. Memiliki
                                      kewenangan pengelolaan proyek dan
                                      review akhir.

  Project Member                      Pengguna yang telah menerima
                                      undangan ke suatu proyek.

  Work Section                        Bagian atau kelompok pekerjaan
                                      dalam proyek.

  Section Member                      Anggota proyek yang ditugaskan ke
                                      Work Section tertentu.

  Task                                Unit pekerjaan yang berada di dalam
                                      satu Work Section.

  Assignee                            Satu pengguna yang menjadi
                                      penanggung jawab utama sebuah Task.

  Submission                          Pengajuan hasil Task oleh Assignee,
                                      termasuk bukti PNG.

  Review                              Pemeriksaan Submission oleh Owner.

  Activity Log                        Catatan aktivitas yang terjadi di
                                      dalam proyek/tugas.

  Notification                        Pemberitahuan kepada pengguna
                                      mengenai peristiwa tertentu.
  -----------------------------------------------------------------------

### 1.3 Prinsip desain sistem

-   Semua akun memiliki kemampuan dasar yang sama.
-   Owner ditentukan per proyek, bukan sebagai role global.
-   Hanya Owner proyek yang dapat mengundang pengguna dan menyetujui
    hasil pekerjaan.
-   Satu Work Section dapat memiliki banyak anggota.
-   Satu Task memiliki satu Assignee utama.
-   Anggota Section dapat membuat dan mengelola Task di Section tempat
    mereka ditugaskan.
-   Setiap pengajuan resmi untuk review wajib menyertakan satu file PNG
    maksimal 2 MB.
-   Status `Done` hanya dapat dicapai setelah Owner menyetujui
    Submission.
-   Metadata Submission tetap disimpan meskipun file bukti telah
    dihapus.

------------------------------------------------------------------------

## 2. Batasan dan Ruang Lingkup

### 2.1 Fitur MVP

  -----------------------------------------------------------------------
  Modul                               Fitur
  ----------------------------------- -----------------------------------
  Authentication                      Register, login, logout, profil
                                      pengguna

  User Identity                       Public User ID unik

  Project                             Membuat, melihat, mengubah,
                                      mengarsipkan proyek

  Invitation                          Mengundang berdasarkan Public User
                                      ID, menerima/menolak

  Project Membership                  Daftar anggota proyek

  Work Section                        Membuat dan mengelola Section

  Section Assignment                  Menambahkan beberapa anggota ke
                                      Section

  Task Management                     Membuat, mengubah, menetapkan
                                      Assignee, tenggat, prioritas

  Task Submission                     Mengirim catatan dan bukti PNG

  Task Review                         Approve atau Request Revision oleh
                                      Owner

  Evidence Management                 Unduh atau hapus bukti setelah
                                      persetujuan

  Notification                        Undangan, penugasan, review, dan
                                      pemberitahuan penting

  Personal Dashboard                  Ringkasan tugas milik pengguna
                                      lintas proyek

  Team Dashboard                      Ringkasan progres proyek untuk
                                      Owner

  Activity Log                        Riwayat aktivitas inti

  Search & Filter                     Pencarian proyek/tugas dan filter
                                      status/tenggat/prioritas
  -----------------------------------------------------------------------

### 2.2 Fitur yang dapat ditunda

-   Live chat atau diskusi real-time.
-   Notifikasi real-time/WebSocket.
-   Kalender interaktif tingkat lanjut.
-   Export laporan PDF/Excel.
-   Checklist bertingkat.
-   Repositori file proyek umum.
-   Integrasi email/WhatsApp.
-   Subtask dan dependensi antartugas.
-   Penilaian performa anggota.
-   Weighted progress.
-   API publik atau aplikasi mobile.

### 2.3 Di luar ruang lingkup MVP

-   Role global Admin/Member.
-   Pembayaran atau langganan.
-   Penyimpanan bukti sebagai BLOB di database.
-   Persetujuan otomatis tanpa Owner.
-   Banyak Assignee utama untuk satu Task.

------------------------------------------------------------------------

## 3. Aktor dan Hak Akses

### 3.1 Aktor

1.  **Guest** --- pengguna yang belum login.
2.  **Authenticated User** --- pengguna yang telah login.
3.  **Project Owner** --- pengguna yang memiliki proyek tertentu.
4.  **Project Member** --- pengguna yang diterima sebagai anggota
    proyek.
5.  **Section Member** --- anggota proyek yang ditugaskan ke Work
    Section tertentu.

Satu orang dapat memiliki beberapa jenis hubungan sekaligus pada proyek
yang berbeda.

### 3.2 Matriks hak akses

  ------------------------------------------------------------------------------------
  Aksi                   Guest         User       Project      Section       Owner
                                                   Member       Member    
  ------------------- ------------ ------------ ------------ ------------ ------------
  Register/Login           ✓           ---          ---          ---          ---

  Melihat profil          ---           ✓            ✓            ✓            ✓
  sendiri                                                                 

  Membuat proyek          ---           ✓            ✓            ✓            ✓

  Melihat proyek yang     ---          ---           ✓            ✓            ✓
  diikuti                                                                 

  Mengundang anggota      ---          ---          ---          ---           ✓

  Menerima/menolak        ---           ✓            ✓            ✓            ✓
  undangan                                                                

  Membuat/mengelola       ---          ---          ---          ---           ✓
  Section                                                                 

  Menambahkan anggota     ---          ---          ---          ---           ✓
  ke Section                                                              

  Melihat Task pada       ---          ---      Sesuai akses      ✓            ✓
  Section                                          proyek                 

  Membuat Task dalam      ---          ---          ---           ✓            ✓
  Section                                                                 

  Mengubah Task           ---          ---          ---         Sesuai         ✓
  sendiri                                                    aturan Task  

  Mengirim Submission     ---          ---          ---          Jika        ✓ jika
                                                               Assignee     menjadi
                                                                            Assignee

  Approve/Request         ---          ---          ---          ---           ✓
  Revision                                                                

  Melihat Team            ---          ---          ---          ---           ✓
  Dashboard                                                               

  Melihat Personal        ---           ✓            ✓            ✓            ✓
  Dashboard                                                               

  Mengelola proyek        ---          ---          ---          ---           ✓
  ------------------------------------------------------------------------------------

**Catatan aturan:** Owner tetap dapat menjadi anggota Section dan
Assignee Task. Jika Owner juga menjadi Assignee, ia tetap tidak boleh
melewati validasi status dan Submission secara diam-diam; keputusan
review dapat dibuat Owner sesuai kebijakan MVP, tetapi sebaiknya sistem
memberi penanda bahwa pengaju dan reviewer adalah orang yang sama. Untuk
MVP, pilihan paling aman adalah melarang Owner melakukan review terhadap
Submission miliknya sendiri apabila ia bertindak sebagai Assignee. Owner
dapat menunjuk reviewer pengganti hanya jika fitur reviewer tambahan
kelak dibuat.

------------------------------------------------------------------------

## 4. Aturan Bisnis (Business Rules)

  -----------------------------------------------------------------------
  Kode                                Aturan
  ----------------------------------- -----------------------------------
  BR-01                               Setiap user memiliki `public_id`
                                      unik.

  BR-02                               User yang membuat Project otomatis
                                      menjadi Owner proyek tersebut.

  BR-03                               Owner otomatis tercatat sebagai
                                      anggota proyek pada tabel
                                      membership.

  BR-04                               Hanya Owner proyek yang dapat
                                      mengirim undangan.

  BR-05                               User tidak dapat mengundang dirinya
                                      sendiri.

  BR-06                               Tidak boleh ada undangan berstatus
                                      Pending yang duplikat untuk
                                      pasangan proyek dan penerima yang
                                      sama.

  BR-07                               User baru menjadi Project Member
                                      setelah menerima undangan.

  BR-08                               Work Section hanya dapat dibuat di
                                      dalam sebuah Project.

  BR-09                               Anggota Section harus terlebih
                                      dahulu menjadi anggota Project
                                      terkait.

  BR-10                               Satu Work Section dapat memiliki
                                      banyak Section Member.

  BR-11                               Satu Task hanya memiliki satu
                                      Assignee utama.

  BR-12                               Task wajib terhubung ke satu Work
                                      Section.

  BR-13                               Assignee Task harus menjadi anggota
                                      Work Section terkait.

  BR-14                               Anggota Section dapat membuat Task
                                      pada Section tersebut.

  BR-15                               Submission resmi wajib memiliki
                                      satu bukti PNG dengan ukuran
                                      maksimal 2 MB.

  BR-16                               Bukti disimpan di private storage,
                                      bukan sebagai BLOB database dan
                                      bukan di folder publik.

  BR-17                               Task berubah menjadi `In Review`
                                      ketika Submission dikirim.

  BR-18                               Hanya Owner proyek yang dapat
                                      melakukan review.

  BR-19                               Owner dapat memilih `Approve` atau
                                      `Request Revision`.

  BR-20                               Request Revision wajib disertai
                                      alasan/catatan revisi.

  BR-21                               Submission lama tetap tercatat
                                      sebagai riwayat setelah revisi
                                      diminta.

  BR-22                               Setelah revisi, Assignee dapat
                                      membuat Submission baru.

  BR-23                               Task hanya menjadi `Done` setelah
                                      Submission disetujui.

  BR-24                               Setelah Approve, Owner memilih
                                      mengunduh bukti atau menghapusnya
                                      tanpa mengunduh.

  BR-25                               File bukti tidak boleh dihapus
                                      hanya karena tombol unduh ditekan.
                                      Penghapusan setelah unduh
                                      memerlukan konfirmasi terpisah.

  BR-26                               Metadata Submission tetap disimpan
                                      setelah file dihapus.

  BR-27                               Progress tidak menghitung Task
                                      `In Review` sebagai selesai.

  BR-28                               User hanya dapat mengakses proyek
                                      dan data yang memang menjadi
                                      haknya.

  BR-29                               Penghapusan Project/Section harus
                                      mempertimbangkan data Task dan
                                      Submission terkait. Gunakan soft
                                      delete atau kebijakan arsip bila
                                      riwayat harus dipertahankan.

  BR-30                               Semua aksi penting harus divalidasi
                                      di server, bukan hanya
                                      disembunyikan dari UI.
  -----------------------------------------------------------------------

### 4.1 Definisi status

**Project** - `Planning` - `Active` - `Completed` - `Archived`

**Invitation** - `Pending` - `Accepted` - `Declined` - `Cancelled`

**Task** - `To Do` - `In Progress` - `In Review` - `Done`

**Submission** - `Pending` - `Approved` - `Revision Requested`

**Priority** - `Low` - `Medium` - `High`

### 4.2 Aturan progres

Untuk MVP, gunakan rata-rata progres setiap Section agar Section yang
memiliki banyak Task tidak otomatis mendominasi keseluruhan proyek.

\[ Progress\_{section} =
`\frac{Jumlah\ Task\ Done}{Total\ Task\ Section}`{=tex}
`\times 100`{=tex} \]

\[ Progress\_{project} =
`\frac{\sum Progress_{section}}{Jumlah\ Section}`{=tex} \]

-   Section tanpa Task ditampilkan sebagai `—` dan tidak dimasukkan ke
    rata-rata proyek.
-   Project tanpa Section memiliki progres 0%.
-   Task `In Review` belum dihitung selesai.
-   Task `Done` dihitung selesai.
-   Tampilkan juga jumlah Task `In Review` secara terpisah agar Owner
    dapat melihat pekerjaan yang menunggu pemeriksaan.

------------------------------------------------------------------------

## 5. Use Case Diagram

### 5.1 Diagram Use Case

``` mermaid
flowchart LR
    Guest[Guest]
    User[Authenticated User]
    Owner[Project Owner]
    Member[Project / Section Member]

    subgraph TF[TaskFlow System]
      UC1((Register))
      UC2((Login))
      UC3((Manage Profile))
      UC4((Create Project))
      UC5((View Project))
      UC6((Invite User))
      UC7((Respond to Invitation))
      UC8((Manage Work Section))
      UC9((Assign Section Members))
      UC10((Create Task))
      UC11((Assign Task))
      UC12((Update Task))
      UC13((Submit Task))
      UC14((Upload PNG Evidence))
      UC15((Review Submission))
      UC16((Approve Submission))
      UC17((Request Revision))
      UC18((Download Evidence))
      UC19((Delete Evidence))
      UC20((View Personal Dashboard))
      UC21((View Team Dashboard))
      UC22((View Notifications))
      UC23((View Activity Log))
      UC24((Search and Filter))
      UC25((Archive Project))
    end

    Guest --> UC1
    Guest --> UC2
    User --> UC3
    User --> UC7
    User --> UC20
    User --> UC22
    User --> UC24

    Owner --> UC4
    Owner --> UC5
    Owner --> UC6
    Owner --> UC8
    Owner --> UC9
    Owner --> UC11
    Owner --> UC15
    Owner --> UC16
    Owner --> UC17
    Owner --> UC18
    Owner --> UC19
    Owner --> UC21
    Owner --> UC23
    Owner --> UC25

    Member --> UC5
    Member --> UC10
    Member --> UC12
    Member --> UC13
    Member --> UC14
    Member --> UC23
    Member --> UC24

    UC13 -. includes .-> UC14
    UC15 -. includes .-> UC16
    UC15 -. alternative .-> UC17
    UC16 -. followed by choice .-> UC18
    UC16 -. followed by choice .-> UC19
```

### 5.2 Daftar Use Case

  -------------------------------------------------------------------------------------
  ID             Use Case        Aktor utama           Prasyarat      Hasil
  -------------- --------------- --------------------- -------------- -----------------
  UC-01          Register        Guest                 Email belum    Akun dibuat
                                                       digunakan      

  UC-02          Login           Guest                 Akun terdaftar User masuk

  UC-03          Create Project  User                  Login          Project dibuat,
                                                                      pembuat menjadi
                                                                      Owner

  UC-04          Invite User     Owner                 Project aktif  Invitation
                                                       dan penerima   Pending
                                                       ditemukan      

  UC-05          Respond         Invitee               Ada undangan   Accepted atau
                 Invitation                            Pending        Declined

  UC-06          Manage Section  Owner                 Owner pada     Section
                                                       Project        dibuat/diubah

  UC-07          Assign Section  Owner                 User adalah    Keanggotaan
                 Member                                Project Member Section dibuat

  UC-08          Create Task     Section Member/Owner  Memiliki akses Task dibuat
                                                       Section        

  UC-09          Assign Task     Section Member/Owner  Assignee       Assignee
                                                       anggota        ditetapkan
                                                       Section        

  UC-10          Update Task     Assignee/authorized   Task dapat     Data Task
                                 user                  diakses        diperbarui

  UC-11          Submit Task     Assignee              Task belum     Submission
                                                       Done           Pending dan Task
                                                                      In Review

  UC-12          Review          Owner                 Submission     Approved atau
                 Submission                            Pending        Revision
                                                                      Requested

  UC-13          Manage Evidence Owner                 Submission     File
                                                       Approved       diunduh/dihapus
                                                                      sesuai pilihan

  UC-14          View Personal   User                  Login          Ringkasan tugas
                 Dashboard                                            pribadi

  UC-15          View Team       Owner                 Owner pada     Ringkasan proyek
                 Dashboard                             Project        dan tim

  UC-16          View            User                  Login          Pemberitahuan
                 Notifications                                        ditampilkan

  UC-17          Archive Project Owner                 Owner pada     Project
                                                       Project        diarsipkan
  -------------------------------------------------------------------------------------

### 5.3 Detail Use Case: Submit Task

-   **Aktor:** Assignee.
-   **Tujuan:** Mengirim hasil pekerjaan untuk diperiksa Owner.
-   **Prasyarat:** User login, menjadi Assignee, Task berstatus
    `In Progress` atau `Revision Requested` sebelumnya.
-   **Alur utama:**
    1.  Assignee membuka detail Task.
    2.  Assignee memilih Submit.
    3.  Sistem menampilkan form catatan dan upload bukti.
    4.  Assignee mengunggah satu file PNG maksimal 2 MB.
    5.  Sistem memvalidasi tipe dan ukuran file.
    6.  Sistem menyimpan file ke private storage.
    7.  Sistem membuat record Submission berstatus Pending.
    8.  Sistem mengubah Task menjadi `In Review`.
    9.  Sistem mengirim notifikasi kepada Owner.
-   **Alur alternatif:**
    -   File bukan PNG: sistem menolak upload.
    -   File melebihi 2 MB: sistem menolak upload.
    -   File gagal disimpan: Submission tidak dibuat.
    -   User bukan Assignee: akses ditolak.
-   **Hasil akhir:** Submission menunggu review.

### 5.4 Detail Use Case: Review Submission

-   **Aktor:** Owner.
-   **Prasyarat:** Ada Submission Pending pada proyek milik Owner.
-   **Alur utama:**
    1.  Owner membuka halaman Review Queue.
    2.  Owner membuka Submission.
    3.  Sistem menampilkan informasi Task, pengaju, catatan, dan bukti
        jika masih tersedia.
    4.  Owner memilih Approve atau Request Revision.
    5.  Jika Approve, sistem menyimpan reviewer, waktu review, dan
        status Approved.
    6.  Task menjadi Done.
    7.  Sistem menampilkan pilihan penanganan bukti.
    8.  Owner memilih Download then Delete atau Delete without Download.
    9.  Jika memilih Download, Owner mengunduh file terlebih dahulu.
    10. Setelah unduhan berhasil dan Owner mengonfirmasi, sistem
        menghapus file fisik.
    11. Metadata Submission tetap ada.
-   **Alur alternatif:**
    -   Request Revision: Owner wajib menulis alasan; Submission lama
        ditandai Revision Requested; Task kembali ke `In Progress`.
    -   Bukti sudah dihapus: halaman menampilkan metadata dan label
        "Evidence deleted".
    -   File tidak ditemukan: sistem memberi pesan bahwa file tidak
        tersedia dan tidak menghapus metadata.
-   **Hasil akhir:** Task Done atau kembali ke In Progress.

------------------------------------------------------------------------

## 6. Activity Diagram

### 6.1 Activity: Pembuatan Project dan Undangan

``` mermaid
flowchart TD
    A([Start]) --> B[User login]
    B --> C[Klik Create Project]
    C --> D[Isi nama, deskripsi, tanggal, deadline]
    D --> E{Validasi berhasil?}
    E -- Tidak --> F[Tampilkan error]
    F --> D
    E -- Ya --> G[Simpan Project]
    G --> H[Set creator sebagai Owner]
    H --> I[Tambahkan Owner ke project_user]
    I --> J[Owner membuka Manage Members]
    J --> K[Masukkan Public User ID]
    K --> L{User ditemukan dan valid?}
    L -- Tidak --> M[Tampilkan pesan error]
    M --> K
    L -- Ya --> N{Sudah anggota atau ada undangan Pending?}
    N -- Ya --> O[Tampilkan informasi status]
    N -- Tidak --> P[Buat Invitation Pending]
    P --> Q[Kirim Notification]
    Q --> R[Invitee membuka Notifications]
    R --> S{Keputusan invitee}
    S -- Decline --> T[Invitation Declined]
    S -- Accept --> U[Invitation Accepted]
    U --> V[Tambahkan ke project_user]
    T --> W([End])
    V --> W
```

### 6.2 Activity: Pengelolaan Work Section dan Task

``` mermaid
flowchart TD
    A([Start]) --> B[Owner membuka Project]
    B --> C[Buat Work Section]
    C --> D[Simpan Section]
    D --> E[Pilih anggota Project]
    E --> F[Tambahkan anggota ke Section]
    F --> G[Section Member membuka Section]
    G --> H[Buat Task]
    H --> I[Isi judul, deskripsi, prioritas, deadline]
    I --> J[Pilih Assignee dari anggota Section]
    J --> K{Data valid?}
    K -- Tidak --> L[Tampilkan error]
    L --> I
    K -- Ya --> M[Simpan Task]
    M --> N[Kirim notifikasi kepada Assignee]
    N --> O[Assignee mengerjakan Task]
    O --> P[Perbarui status/progres]
    P --> Q([End])
```

### 6.3 Activity: Submission dan Review

``` mermaid
flowchart TD
    A([Start]) --> B[Assignee menyelesaikan pekerjaan]
    B --> C[Buka Submit Task]
    C --> D[Isi catatan dan upload PNG]
    D --> E{PNG valid dan <= 2 MB?}
    E -- Tidak --> F[Tampilkan validasi]
    F --> D
    E -- Ya --> G[Simpan file private]
    G --> H[Buat Submission Pending]
    H --> I[Task menjadi In Review]
    I --> J[Notifikasi Owner]
    J --> K[Owner membuka Review Queue]
    K --> L[Periksa bukti dan catatan]
    L --> M{Keputusan Owner}
    M -- Request Revision --> N[Isi alasan revisi]
    N --> O[Submission Revision Requested]
    O --> P[Task kembali In Progress]
    P --> Q[Notifikasi Assignee]
    Q --> B
    M -- Approve --> R[Submission Approved]
    R --> S[Task menjadi Done]
    S --> T{Penanganan bukti}
    T -- Download then Delete --> U[Unduh file]
    U --> V{Unduhan berhasil dan Owner konfirmasi?}
    V -- Tidak --> W[File tetap disimpan]
    V -- Ya --> X[Hapus file fisik]
    T -- Delete without Download --> Y[Konfirmasi penghapusan]
    Y --> X
    T -- Keep temporarily --> W
    X --> Z[Simpan evidence_deleted_at]
    W --> AA[Metadata tetap tersimpan]
    Z --> AA
    AA --> AB([End])
```

### 6.4 Activity: Mengakses Dashboard

``` mermaid
flowchart TD
    A([Start]) --> B[User login]
    B --> C[Buka Dashboard]
    C --> D{Apakah user Owner proyek?}
    D -- Ya --> E[Tampilkan Personal Dashboard]
    E --> F[Pilih Team Dashboard proyek]
    F --> G[Ambil data seluruh Section dan Task proyek]
    G --> H[Hitung progres dan statistik tim]
    D -- Tidak --> I[Tampilkan Personal Dashboard]
    I --> J[Ambil Task yang ditugaskan kepada user]
    J --> K[Kelompokkan berdasarkan proyek dan status]
    H --> L[Tampilkan grafik dan tabel]
    K --> M[Tampilkan tugas, deadline, dan notifikasi]
    L --> N([End])
    M --> N
```

------------------------------------------------------------------------

## 7. Sequence Diagram

### 7.1 Sequence: Create Project

``` mermaid
sequenceDiagram
    actor User
    participant UI as Blade UI
    participant Controller
    participant Project as Project Model
    participant DB as MySQL

    User->>UI: Submit form Create Project
    UI->>Controller: POST /projects
    Controller->>Controller: Validate input
    Controller->>DB: Begin transaction
    Controller->>Project: Create project(owner_id)
    Project->>DB: INSERT projects
    Controller->>DB: INSERT project_user(owner)
    Controller->>DB: Commit transaction
    Controller-->>UI: Redirect project detail
    UI-->>User: Show project created
```

### 7.2 Sequence: Invitation

``` mermaid
sequenceDiagram
    actor Owner
    participant UI as Blade UI
    participant Controller
    participant UserModel as User Model
    participant Invitation
    participant Notification
    participant DB as MySQL

    Owner->>UI: Enter Public User ID
    UI->>Controller: POST invitation
    Controller->>UserModel: Find by public_id
    UserModel->>DB: SELECT user
    DB-->>UserModel: User data
    Controller->>Controller: Authorize Owner
    Controller->>Controller: Check self/duplicate/member
    Controller->>Invitation: Create Pending invitation
    Invitation->>DB: INSERT invitations
    Controller->>Notification: Notify invitee
    Notification->>DB: INSERT notifications
    Controller-->>UI: Invitation sent
    UI-->>Owner: Show success

    actor Invitee
    Invitee->>UI: Accept invitation
    UI->>Controller: POST accept
    Controller->>Invitation: Verify pending invitation
    Controller->>DB: Begin transaction
    Controller->>DB: Update invitation Accepted
    Controller->>DB: Insert project_user
    Controller->>DB: Commit
    Controller-->>UI: Redirect project
```

### 7.3 Sequence: Submit Task

``` mermaid
sequenceDiagram
    actor Assignee
    participant UI as Blade UI
    participant Controller
    participant Policy
    participant Storage as Private Storage
    participant Submission
    participant Task
    participant DB as MySQL
    participant Notification

    Assignee->>UI: Submit Task + PNG
    UI->>Controller: POST submission
    Controller->>Policy: Authorize Assignee
    Policy-->>Controller: Allowed
    Controller->>Controller: Validate PNG and max 2 MB
    Controller->>Storage: Store evidence
    Storage-->>Controller: Evidence path
    Controller->>DB: Begin transaction
    Controller->>Submission: Create Pending record
    Submission->>DB: INSERT task_submissions
    Controller->>Task: Set status In Review
    Task->>DB: UPDATE tasks
    Controller->>DB: Commit
    Controller->>Notification: Notify Project Owner
    Notification->>DB: INSERT notification
    Controller-->>UI: Submission successful
    UI-->>Assignee: Show In Review
```

### 7.4 Sequence: Review dan Evidence Lifecycle

``` mermaid
sequenceDiagram
    actor Owner
    participant UI as Review UI
    participant Controller
    participant Policy
    participant Submission
    participant Task
    participant Storage as Private Storage
    participant DB as MySQL
    participant Notification

    Owner->>UI: Open pending submission
    UI->>Controller: GET submission
    Controller->>Policy: Authorize Project Owner
    Policy-->>Controller: Allowed
    Controller->>Submission: Load submission and evidence metadata
    Submission->>DB: SELECT submission
    DB-->>UI: Submission detail

    alt Approve
        Owner->>UI: Click Approve
        UI->>Controller: POST approve
        Controller->>DB: Begin transaction
        Controller->>Submission: Set Approved/reviewer/reviewed_at
        Controller->>Task: Set Done
        Controller->>DB: Commit
        Controller->>Notification: Notify Assignee
        Controller-->>UI: Show evidence handling choices

        alt Download then Delete
            Owner->>UI: Request download
            UI->>Controller: GET private evidence
            Controller->>Storage: Read authorized file
            Storage-->>Owner: Download response
            Owner->>UI: Confirm deletion
            UI->>Controller: DELETE evidence
            Controller->>Storage: Delete file
            Controller->>DB: Set evidence_deleted_at
        else Delete without Download
            Owner->>UI: Confirm delete
            UI->>Controller: DELETE evidence
            Controller->>Storage: Delete file
            Controller->>DB: Set evidence_deleted_at
        else Keep temporarily
            Owner->>UI: Keep evidence
            UI-->>Owner: File remains available
        end
    else Request Revision
        Owner->>UI: Enter revision note
        UI->>Controller: POST request-revision
        Controller->>DB: Begin transaction
        Controller->>Submission: Set Revision Requested
        Controller->>Task: Set In Progress
        Controller->>DB: Commit
        Controller->>Notification: Notify Assignee with reason
        Controller-->>UI: Revision requested
    end
```

### 7.5 Sequence: Dashboard Data

``` mermaid
sequenceDiagram
    actor User
    participant UI as Dashboard
    participant Controller
    participant Policy
    participant Query as Eloquent Queries
    participant DB as MySQL

    User->>UI: Open dashboard
    UI->>Controller: GET /dashboard
    Controller->>Query: Get user's assigned tasks
    Query->>DB: SELECT tasks by assignee
    DB-->>Query: Task collection
    Controller->>Controller: Calculate personal statistics
    Controller-->>UI: Personal dashboard data

    opt User opens Team Dashboard
        Controller->>Policy: Check project ownership
        Policy-->>Controller: Allowed/Denied
        Controller->>Query: Get project sections and tasks
        Query->>DB: SELECT related project data
        DB-->>Query: Project data
        Controller->>Controller: Aggregate project statistics
        Controller-->>UI: Team dashboard data
    end
```

------------------------------------------------------------------------

## 8. Class Diagram

``` mermaid
classDiagram
    class User {
      +int id
      +string public_id
      +string name
      +string email
      +string password
      +createProject()
      +acceptInvitation()
      +declineInvitation()
    }

    class Project {
      +int id
      +int owner_id
      +string name
      +text description
      +date start_date
      +date deadline
      +string status
      +calculateProgress()
      +archive()
    }

    class ProjectMembership {
      +int project_id
      +int user_id
      +datetime joined_at
    }

    class Invitation {
      +int id
      +int project_id
      +int inviter_id
      +int invitee_id
      +string status
      +datetime responded_at
      +accept()
      +decline()
      +cancel()
    }

    class WorkSection {
      +int id
      +int project_id
      +string name
      +text description
      +date deadline
      +calculateProgress()
    }

    class SectionMembership {
      +int work_section_id
      +int user_id
    }

    class Task {
      +int id
      +int work_section_id
      +int creator_id
      +int assignee_id
      +string title
      +text description
      +string priority
      +string status
      +date deadline
      +submit()
      +markInReview()
      +markDone()
      +calculateIsOverdue()
    }

    class TaskSubmission {
      +int id
      +int task_id
      +int submitted_by
      +string evidence_path
      +text note
      +string status
      +text review_note
      +int reviewed_by
      +datetime submitted_at
      +datetime reviewed_at
      +datetime evidence_deleted_at
      +approve()
      +requestRevision()
      +markEvidenceDeleted()
    }

    class TaskComment {
      +int id
      +int task_id
      +int user_id
      +text comment
    }

    class TaskChecklist {
      +int id
      +int task_id
      +string title
      +boolean is_completed
    }

    class TaskActivity {
      +int id
      +int task_id
      +int user_id
      +string action
      +text description
    }

    class Notification {
      +string id
      +string type
      +text data
      +datetime read_at
    }

    User "1" --> "0..*" Project : owns
    User "0..*" --> "0..*" Project : joins
    Project "1" --> "0..*" ProjectMembership
    Project "1" --> "0..*" Invitation
    User "1" --> "0..*" Invitation : invites
    User "1" --> "0..*" Invitation : receives
    Project "1" --> "0..*" WorkSection
    WorkSection "0..*" --> "0..*" User : members
    WorkSection "1" --> "0..*" Task
    User "1" --> "0..*" Task : creates
    User "1" --> "0..*" Task : assigned
    Task "1" --> "0..*" TaskSubmission
    User "1" --> "0..*" TaskSubmission : submits
    User "1" --> "0..*" TaskSubmission : reviews
    Task "1" --> "0..*" TaskComment
    Task "1" --> "0..*" TaskChecklist
    Task "1" --> "0..*" TaskActivity
    User "1" --> "0..*" TaskComment
    User "1" --> "0..*" TaskActivity
    User "1" --> "0..*" Notification
```

### 8.1 Penjelasan relasi

-   `User` ke `Project`: satu User dapat memiliki banyak Project melalui
    `owner_id`.
-   `User` ke `Project`: relasi anggota bersifat many-to-many melalui
    `project_user`.
-   `Project` ke `WorkSection`: satu Project memiliki banyak Section.
-   `WorkSection` ke `User`: many-to-many melalui `work_section_user`.
-   `WorkSection` ke `Task`: satu Section memiliki banyak Task.
-   `Task` ke `User`: satu Task memiliki satu Assignee utama.
-   `Task` ke `TaskSubmission`: satu Task dapat memiliki banyak
    Submission karena proses revisi.
-   `TaskSubmission` ke `User`: satu Submission memiliki pengaju dan
    reviewer.
-   `Task` ke `TaskComment`, `TaskChecklist`, dan `TaskActivity`: satu
    Task dapat memiliki banyak data pendukung.

------------------------------------------------------------------------

## 9. Entity Relationship Diagram (ERD)

``` mermaid
erDiagram
    USERS ||--o{ PROJECTS : owns
    USERS ||--o{ PROJECT_USER : joins
    PROJECTS ||--o{ PROJECT_USER : has
    PROJECTS ||--o{ INVITATIONS : receives
    USERS ||--o{ INVITATIONS : sends
    USERS ||--o{ INVITATIONS : receives
    PROJECTS ||--o{ WORK_SECTIONS : contains
    WORK_SECTIONS ||--o{ WORK_SECTION_USER : has
    USERS ||--o{ WORK_SECTION_USER : assigned
    WORK_SECTIONS ||--o{ TASKS : contains
    USERS ||--o{ TASKS : creates
    USERS ||--o{ TASKS : assigned
    TASKS ||--o{ TASK_SUBMISSIONS : has
    USERS ||--o{ TASK_SUBMISSIONS : submits
    USERS ||--o{ TASK_SUBMISSIONS : reviews
    TASKS ||--o{ TASK_COMMENTS : has
    USERS ||--o{ TASK_COMMENTS : writes
    TASKS ||--o{ TASK_CHECKLISTS : has
    TASKS ||--o{ TASK_ACTIVITIES : records
    USERS ||--o{ TASK_ACTIVITIES : performs

    USERS {
      bigint id PK
      varchar public_id UK
      varchar name
      varchar email UK
      varchar password
      timestamps timestamps
    }
    PROJECTS {
      bigint id PK
      bigint owner_id FK
      varchar name
      text description
      date start_date
      date deadline
      varchar status
      timestamps timestamps
      softDeletes deleted_at
    }
    PROJECT_USER {
      bigint project_id PK,FK
      bigint user_id PK,FK
      datetime joined_at
      timestamps timestamps
    }
    INVITATIONS {
      bigint id PK
      bigint project_id FK
      bigint inviter_id FK
      bigint invitee_id FK
      varchar status
      datetime responded_at
      timestamps timestamps
    }
    WORK_SECTIONS {
      bigint id PK
      bigint project_id FK
      varchar name
      text description
      date deadline
      timestamps timestamps
      softDeletes deleted_at
    }
    WORK_SECTION_USER {
      bigint work_section_id PK,FK
      bigint user_id PK,FK
      timestamps timestamps
    }
    TASKS {
      bigint id PK
      bigint work_section_id FK
      bigint creator_id FK
      bigint assignee_id FK
      varchar title
      text description
      varchar priority
      varchar status
      date deadline
      timestamps timestamps
      softDeletes deleted_at
    }
    TASK_SUBMISSIONS {
      bigint id PK
      bigint task_id FK
      bigint submitted_by FK
      varchar evidence_path
      varchar evidence_original_name
      text note
      varchar status
      text review_note
      bigint reviewed_by FK
      datetime submitted_at
      datetime reviewed_at
      datetime evidence_deleted_at
      timestamps timestamps
    }
    TASK_COMMENTS {
      bigint id PK
      bigint task_id FK
      bigint user_id FK
      text comment
      timestamps timestamps
    }
    TASK_CHECKLISTS {
      bigint id PK
      bigint task_id FK
      varchar title
      boolean is_completed
      timestamps timestamps
    }
    TASK_ACTIVITIES {
      bigint id PK
      bigint task_id FK
      bigint user_id FK
      varchar action
      text description
      timestamps timestamps
    }
```

### 9.1 Rekomendasi constraint dan index

  -------------------------------------------------------------------------
  Tabel                   Constraint / Index        Tujuan
  ----------------------- ------------------------- -----------------------
  users                   UNIQUE(public_id)         Public ID tidak boleh
                                                    kembar

  users                   UNIQUE(email)             Email unik

  project_user            UNIQUE(project_id,        Tidak ada membership
                          user_id)                  ganda

  work_section_user       UNIQUE(work_section_id,   Tidak ada assignment
                          user_id)                  Section ganda

  invitations             INDEX(project_id,         Pencarian undangan
                          invitee_id, status)       aktif

  tasks                   INDEX(work_section_id,    Filter Task per Section
                          status)                   

  tasks                   INDEX(assignee_id,        Dashboard personal
                          status, deadline)         

  task_submissions        INDEX(task_id,            Riwayat Submission
                          submitted_at)             

  task_submissions        INDEX(status,             Review Queue
                          reviewed_at)              

  notifications           Index bawaan Laravel      Pengambilan notifikasi
  -------------------------------------------------------------------------

**Catatan implementasi:** Unique constraint untuk undangan Pending yang
aktif tidak selalu mudah dibuat sebagai partial unique index lintas
database. Lakukan pemeriksaan duplikasi dalam transaction dan
pertimbangkan strategi database sesuai MySQL yang digunakan.

### 9.2 Catatan integritas data

1.  Saat Project dibuat, simpan Project dan membership Owner dalam satu
    database transaction.
2.  Saat undangan diterima, update Invitation dan insert membership
    dalam satu transaction.
3.  Pastikan anggota Section adalah anggota Project yang sama. Validasi
    ini harus dilakukan pada service/policy atau aturan database
    tambahan.
4.  Pastikan Assignee adalah anggota Section yang sama.
5.  Gunakan foreign key dengan kebijakan `restrict` atau soft delete
    untuk data yang memiliki riwayat.
6.  Jangan menghapus record Submission saat file bukti dihapus.
7.  Simpan path file relatif, bukan URL publik.
8.  Simpan waktu dalam timezone database yang konsisten; tampilkan
    sesuai timezone pengguna.

------------------------------------------------------------------------

## 10. Rancangan Tabel Database

  -----------------------------------------------------------------------
  Tabel                   Fungsi                  Kolom penting
  ----------------------- ----------------------- -----------------------
  `users`                 Akun pengguna           `id`, `public_id`,
                                                  `name`, `email`,
                                                  `password`

  `projects`              Data proyek             `id`, `owner_id`,
                                                  `name`, `description`,
                                                  `start_date`,
                                                  `deadline`, `status`

  `project_user`          Anggota proyek          `project_id`,
                                                  `user_id`, `joined_at`

  `invitations`           Undangan proyek         `project_id`,
                                                  `inviter_id`,
                                                  `invitee_id`, `status`,
                                                  `responded_at`

  `work_sections`         Bagian pekerjaan        `project_id`, `name`,
                                                  `description`,
                                                  `deadline`

  `work_section_user`     Anggota Section         `work_section_id`,
                                                  `user_id`

  `tasks`                 Tugas                   `work_section_id`,
                                                  `creator_id`,
                                                  `assignee_id`, `title`,
                                                  `priority`, `status`,
                                                  `deadline`

  `task_submissions`      Riwayat pengajuan       `task_id`,
                                                  `submitted_by`,
                                                  `evidence_path`,
                                                  `note`, `status`,
                                                  `review_note`,
                                                  `reviewed_by`,
                                                  timestamps

  `task_comments`         Komentar tugas          `task_id`, `user_id`,
                                                  `comment`

  `task_checklists`       Checklist tugas         `task_id`, `title`,
                                                  `is_completed`

  `task_activities`       Riwayat aktivitas tugas `task_id`, `user_id`,
                                                  `action`, `description`

  `notifications`         Notifikasi Laravel      Struktur bawaan Laravel
  -----------------------------------------------------------------------

### 10.1 Kolom tambahan yang disarankan

-   `invitations`: `expires_at` opsional agar undangan lama dapat
    kedaluwarsa.
-   `task_submissions`: `evidence_mime_type`, `evidence_size`,
    `evidence_original_name` untuk metadata audit.
-   `task_submissions`: `evidence_deleted_by` jika ingin tahu siapa yang
    menghapus file.
-   `tasks`: `completed_at` untuk waktu Task disetujui.
-   `projects`: `completed_at` dan `archived_at` bila dibutuhkan.
-   `work_sections`: `position` untuk urutan tampilan.
-   `tasks`: `position` untuk urutan Kanban.

------------------------------------------------------------------------

## 11. Rancangan UI/UX

### 11.1 Arah visual

Konsep: **Digital Sticky Notes + Modern SaaS Dashboard**.

Rekomendasi awal adalah gaya *Minimal Sticky Notes*: tetap memiliki
karakter sticky notes, tetapi layout dashboard bersih dan mudah dibaca.
Hindari membuat semua elemen terlihat seperti kertas tempel agar
aplikasi tidak terasa berantakan.

**Palet awal (dapat disesuaikan):**

  Token           Peran             Contoh warna
  --------------- ----------------- --------------
  Background      Latar utama       `#F7F5EF`
  Surface         Panel/kartu       `#FFFFFF`
  Ink             Teks utama        `#252525`
  Muted           Teks sekunder     `#77736B`
  Note Yellow     To Do / catatan   `#F7E7A8`
  Note Lavender   In Progress       `#DED7F7`
  Note Pink       In Review         `#F7D5DE`
  Note Sage       Done              `#D8E9D5`
  Accent          Tombol utama      `#D97745`
  Border          Garis pembatas    `#E8E3D8`

Warna di atas adalah titik awal, bukan keputusan final. Pastikan kontras
teks cukup dan status tidak hanya dibedakan dengan warna; gunakan label
dan ikon juga.

### 11.2 Prinsip UI

-   Sidebar konsisten untuk navigasi utama.
-   Header menampilkan judul halaman, pencarian, notifikasi, dan profil.
-   Gunakan kartu sticky-note untuk Task, ringkasan proyek, dan catatan
    singkat.
-   Gunakan tabel untuk data padat seperti anggota, undangan, dan
    riwayat Submission.
-   Gunakan Kanban untuk memindahkan fokus antarstatus Task.
-   Gunakan modal/drawer untuk form singkat; gunakan halaman khusus
    untuk form panjang.
-   Tampilkan konfirmasi sebelum aksi destruktif.
-   Sediakan empty state yang menjelaskan langkah berikutnya.
-   Sediakan loading state, error state, dan success feedback.
-   Jangan mengandalkan warna saja untuk menunjukkan status.
-   Desain harus responsif untuk desktop, tablet, dan ponsel.

### 11.3 Struktur navigasi

**Sidebar utama** - Overview - My Tasks - My Projects - Invitations -
Notifications - Profile - Settings

**Di dalam Project** - Project Overview - Board - Work Sections -
Members - Review Queue (Owner only) - Activity - Project Settings (Owner
only)

### 11.4 Daftar halaman dan komponen

  -----------------------------------------------------------------------
  Halaman                 Komponen utama          Aksi
  ----------------------- ----------------------- -----------------------
  Login                   Email, password,        Login
                          remember me             

  Register                Nama, email, password,  Register
                          konfirmasi              

  Personal Dashboard      Summary cards, task     Buka Task
                          list, chart, deadlines  

  My Tasks                Filter, search,         Update Task
                          table/list/Kanban       

  My Projects             Project cards,          Buka Project
                          progress, deadline      

  Create/Edit Project     Form project            Save

  Project Overview        Progress, anggota,      Kelola Project
                          Section, deadline       

  Project Board           Kanban columns          Buka Task

  Work Section Detail     Section header,         Create Task
                          anggota, Task list      

  Task Detail             Deskripsi, status,      Update/Submit
                          assignee, komentar,     
                          riwayat                 

  Invitation Center       Daftar undangan         Accept/Decline

  Member Management       Tabel anggota dan       Invite
                          invitation              

  Review Queue            Tabel Submission        Review
                          Pending                 

  Review Detail           Preview PNG, catatan,   Approve/Revision
                          riwayat, action buttons 

  Notifications           Notification list       Mark as read

  Activity Log            Timeline/table          Filter
                          aktivitas               

  Profile                 Informasi pengguna dan  Edit
                          Public ID               
  -----------------------------------------------------------------------

### 11.5 Dashboard personal

**Tujuan:** Menjawab dengan cepat: "Apa yang harus saya kerjakan
berikutnya?"

Komponen: 1. Greeting dan tanggal. 2. Summary cards: - Assigned to Me -
In Progress - In Review - Overdue - Completed 3. "My Tasks" dengan
filter status, proyek, prioritas, dan deadline. 4. Upcoming Deadlines.
5. Recent Activity. 6. Progress per Project. 7. Quick Actions: Create
Project dan Open Invitations.

**Tabel My Tasks yang disarankan:**

  -------------------------------------------------------------------------------
  Task            Project     Work Section    Priority    Status      Deadline
  --------------- ----------- --------------- ----------- ----------- -----------
  Landing page    Website     Frontend        High        In Progress 18 Dec
                  Revamp                                              

  API             Internal    Documentation   Medium      To Do       20 Dec
  documentation   Tools                                               
  -------------------------------------------------------------------------------

Kolom Assignee dapat ditampilkan jika tabel digunakan untuk konteks tim;
untuk Personal Dashboard, Assignee biasanya tidak perlu karena semua
baris adalah tugas pengguna.

### 11.6 Team Dashboard (Owner)

**Tujuan:** Memberi gambaran kesehatan proyek dan pekerjaan tim.

Komponen: - Project Progress (angka persentase + progress bar). - Total
Tasks, Done, In Progress, In Review, To Do, Overdue. - Progress per Work
Section. - Workload per Member. - Review Queue. - Upcoming Deadlines. -
Recent Project Activity.

**Tabel progres Section:**

  ---------------------------------------------------------------------------
  Work         Members      Total       Done  In Review    Overdue   Progress
  Section                   Tasks                                  
  --------- ---------- ---------- ---------- ---------- ---------- ----------
  UI/UX              3         12          7          2          1        58%

  Backend            2         10          4          1          2        40%

  Testing            2          8          2          1          0        25%
  ---------------------------------------------------------------------------

Angka pada tabel ini hanya contoh untuk rancangan tampilan, bukan data
nyata.

### 11.7 Task Board (Kanban)

Empat kolom utama: - To Do - In Progress - In Review - Done

Setiap Task Card menampilkan: - Judul Task. - Nama Project/Section (jika
konteks membutuhkan). - Avatar/nama Assignee. - Priority label. -
Deadline. - Indikator overdue. - Ikon komentar atau checklist jika fitur
tersebut aktif.

**Aturan interaksi:** Drag-and-drop tidak boleh menjadi cara untuk
melewati workflow. Memindahkan Task ke `In Review` harus melalui
Submission valid. Memindahkan Task ke `Done` hanya melalui persetujuan
Owner. Jika drag-and-drop digunakan, server tetap memvalidasi transisi
status.

### 11.8 Review Queue dan Review Detail

Review Queue menggunakan tabel dengan kolom: - Task - Section -
Submitted By - Submitted At - Submission Age - Action

Review Detail: - Informasi Task. - Informasi pengaju. - Catatan
Submission. - Preview PNG. - Ukuran file dan nama file. - Riwayat
Submission sebelumnya. - Tombol Approve. - Tombol Request Revision. -
Input alasan revisi. - Pilihan penanganan bukti setelah Approve.

**Penting:** Jangan menghapus file ketika tombol Download ditekan.
Setelah response download diberikan, tampilkan tindakan terpisah untuk
konfirmasi penghapusan. Simpan `evidence_deleted_at` hanya setelah
penghapusan file berhasil atau file memang sudah tidak ada dan kasusnya
ditangani secara eksplisit.

### 11.9 Responsive behavior

  -----------------------------------------------------------------------
  Area              Desktop           Tablet            Mobile
  ----------------- ----------------- ----------------- -----------------
  Sidebar           Expanded          Collapsible       Drawer

  Dashboard cards   4--5 kolom        2 kolom           1 kolom

  Kanban            4 kolom           Horizontal scroll Horizontal scroll
                                                        / grouped list

  Data table        Full table        Horizontal scroll Card/list
                                                        alternative

  Task detail       Two-column layout One/two columns   Single column

  Review evidence   Preview + detail  Stacked           Stacked
                    side-by-side                        
  -----------------------------------------------------------------------

### 11.10 Aksesibilitas

-   Kontras teks memenuhi standar keterbacaan.
-   Semua input memiliki label.
-   Tombol memiliki teks/accessible name yang jelas.
-   Status tidak hanya ditandai warna.
-   Navigasi dapat digunakan dengan keyboard.
-   Fokus keyboard terlihat.
-   Pesan error menjelaskan cara memperbaiki input.
-   Ukuran target sentuh cukup nyaman di perangkat mobile.
-   Grafik memiliki judul, label, dan ringkasan teks.

------------------------------------------------------------------------

## 12. Tabel, Grafik, dan Analitik

### 12.1 Grafik yang direkomendasikan

  -----------------------------------------------------------------------
  Grafik            Jenis             Data              Pengguna
  ----------------- ----------------- ----------------- -----------------
  Task Status       Donut/Pie         Jumlah Task per   Owner
  Distribution                        status            

  Project Progress  Progress bar      Persentase        Owner
                                      progres           

  Section Progress  Horizontal bar    Progres tiap      Owner
                                      Section           

  Member Workload   Horizontal bar    Task aktif per    Owner
                                      anggota           

  Task Completion   Line chart        Task selesai per  Owner
  Trend                               hari/minggu       

  Personal Task     Donut             Status Task       Semua User
  Status                              pengguna          

  Upcoming          Timeline/bar      Task berdasarkan  Semua User
  Deadlines                           tenggat           
  -----------------------------------------------------------------------

### 12.2 Contoh data untuk mockup grafik

Data berikut adalah data dummy untuk menguji desain, bukan hasil sistem.

``` json
{
  "task_status": {
    "To Do": 8,
    "In Progress": 12,
    "In Review": 4,
    "Done": 16
  },
  "section_progress": [
    {"section": "UI/UX", "progress": 58},
    {"section": "Backend", "progress": 40},
    {"section": "Testing", "progress": 25}
  ],
  "weekly_completed": [
    {"week": "Week 1", "completed": 3},
    {"week": "Week 2", "completed": 5},
    {"week": "Week 3", "completed": 4},
    {"week": "Week 4", "completed": 8}
  ]
}
```

### 12.3 Definisi metrik

  -----------------------------------------------------------------------
  Metrik                              Definisi
  ----------------------------------- -----------------------------------
  Total Tasks                         Semua Task aktif dalam cakupan
                                      proyek

  Completed Tasks                     Task berstatus Done

  Pending Review                      Task berstatus In Review

  Overdue Tasks                       Task belum Done dan deadline
                                      sebelum tanggal saat ini

  Completion Rate                     Done / Total Task × 100%

  Section Progress                    Done pada Section / Total Task
                                      Section × 100%

  Project Progress                    Rata-rata progres Section yang
                                      memiliki Task

  Member Workload                     Jumlah Task aktif yang ditugaskan
                                      ke anggota

  Review Waiting Time                 Waktu sejak Submission dikirim
                                      sampai direview

  On-time Completion                  Task selesai pada atau sebelum
                                      deadline
  -----------------------------------------------------------------------

### 12.4 Prinsip visualisasi data

-   Gunakan grafik hanya jika membantu pengambilan keputusan.
-   Sertakan angka total agar grafik tidak perlu ditebak.
-   Sertakan label dan tooltip.
-   Gunakan rentang waktu yang jelas untuk grafik tren.
-   Bedakan nilai nol dan data yang belum tersedia.
-   Jangan menampilkan grafik yang menyesatkan akibat denominator
    kosong.
-   Untuk progres, tampilkan formula yang konsisten di semua halaman.

------------------------------------------------------------------------

## 13. State Diagram

### 13.1 Task State

``` mermaid
stateDiagram-v2
    [*] --> ToDo
    ToDo --> InProgress: Assignee mulai bekerja
    InProgress --> InReview: Submission valid dikirim
    InReview --> Done: Owner Approve
    InReview --> InProgress: Owner Request Revision
    Done --> [*]
```

Task `Done` tidak dapat dikembalikan ke status sebelumnya secara
langsung pada MVP. Jika pekerjaan perlu dibuka kembali, buat aksi khusus
`Reopen Task` oleh Owner dan catat dalam Activity Log.

### 13.2 Submission State

``` mermaid
stateDiagram-v2
    [*] --> Pending: Assignee submit
    Pending --> Approved: Owner approve
    Pending --> RevisionRequested: Owner request revision
    Approved --> [*]
    RevisionRequested --> [*]
```

Setiap revisi menghasilkan record Submission baru. Record Submission
lama tidak diubah menjadi Submission baru dan tidak dihapus.

### 13.3 Invitation State

``` mermaid
stateDiagram-v2
    [*] --> Pending: Owner invite
    Pending --> Accepted: Invitee accept
    Pending --> Declined: Invitee decline
    Pending --> Cancelled: Owner cancel
    Accepted --> [*]
    Declined --> [*]
    Cancelled --> [*]
```

------------------------------------------------------------------------

## 14. Validasi dan Keamanan

### 14.1 Validasi utama

  -----------------------------------------------------------------------
  Data                                Validasi
  ----------------------------------- -----------------------------------
  Name                                Required, string, panjang wajar

  Email                               Required, valid email, unique

  Public User ID                      Unique, format konsisten

  Project name                        Required, panjang wajar

  Project deadline                    Tidak lebih awal dari start date

  Invitation                          Penerima harus ada, bukan diri
                                      sendiri, bukan anggota, tidak ada
                                      Pending duplikat

  Section member                      Harus anggota Project

  Task title                          Required

  Assignee                            Harus anggota Section

  Task deadline                       Valid date

  Evidence                            Required, PNG, maksimal 2048 KB

  Revision note                       Required ketika Request Revision

  Evidence deletion                   Hanya Owner, Submission Approved,
                                      dan file sesuai Submission
  -----------------------------------------------------------------------

### 14.2 Evidence upload

Rekomendasi Laravel: - Validasi file menggunakan rule `mimes:png` dan
`max:2048`. - Validasi MIME/content di server; jangan hanya percaya nama
ekstensi. - Simpan di disk private. - Gunakan nama file acak/UUID. -
Jangan menerima path file dari input pengguna. - Akses file melalui
controller yang memeriksa authorization. - Jangan menyimpan file sebagai
BLOB di MySQL. - Simpan metadata file di `task_submissions`. - Tangani
kegagalan database/storage dengan transaction dan cleanup file agar
tidak meninggalkan file yatim. - Jangan pernah menghapus bukti hanya
karena halaman ditutup atau unduhan dimulai.

### 14.3 Authorization

Gunakan Laravel Policies/Gates dan validasi server-side untuk: - Owner
proyek. - Project Member. - Section Member. - Assignee Task. - Reviewer
Submission. - Pengunduh bukti. - Penghapus bukti.

Jangan mengandalkan: - Tombol yang disembunyikan di Blade. - ID yang
tidak terlihat di UI. - Pemeriksaan JavaScript saja. - Asumsi bahwa user
tidak akan mengubah request.

### 14.4 Perlindungan tambahan

-   CSRF protection.
-   Password hashing bawaan Laravel.
-   Rate limit login dan endpoint sensitif.
-   Validasi ownership pada setiap resource.
-   Hindari IDOR dengan memeriksa relasi akses setiap kali data dibuka.
-   Batasi ukuran dan tipe upload.
-   Escape output teks untuk mencegah XSS.
-   Gunakan transaction untuk perubahan multi-tabel.
-   Catat aksi sensitif pada Activity Log.

------------------------------------------------------------------------

## 15. Notifikasi

### 15.1 Jenis notifikasi

  Event                 Penerima          Isi
  --------------------- ----------------- -------------------------------
  Project Invitation    Invitee           Undangan bergabung ke Project
  Invitation Accepted   Owner             User menerima undangan
  Invitation Declined   Owner             User menolak undangan
  Section Assignment    Section Member    Ditambahkan ke Work Section
  Task Assigned         Assignee          Mendapat Task baru
  Task Submission       Owner             Task menunggu review
  Revision Requested    Assignee          Task perlu diperbaiki
  Submission Approved   Assignee          Submission disetujui
  Deadline Reminder     Assignee          Deadline mendekat
  Task Overdue          Assignee, Owner   Task melewati deadline
  Project Archived      Project Member    Project diarsipkan

### 15.2 Aturan notifikasi

-   Simpan notifikasi menggunakan database notifications Laravel.
-   Notifikasi memiliki status read/unread.
-   Hindari mengirim notifikasi ganda untuk event yang sama.
-   Notifikasi tidak menggantikan authorization.
-   Untuk MVP, polling atau refresh biasa sudah cukup; realtime dapat
    ditambahkan nanti.

------------------------------------------------------------------------

## 16. Activity Log

Aktivitas yang disarankan untuk dicatat:

-   Project created/updated/archived.
-   Invitation sent/accepted/declined/cancelled.
-   Work Section created/updated/deleted.
-   Member assigned/removed from Section.
-   Task created/updated/assigned.
-   Task status changed.
-   Submission submitted.
-   Submission approved.
-   Revision requested.
-   Evidence downloaded (opsional, jika perlu audit).
-   Evidence deleted.
-   Task reopened.

**Kolom minimum:** actor/user, target Task atau Project, action,
description, timestamp.

Untuk MVP, `task_activities` dapat digunakan untuk aktivitas yang
terkait Task. Jika nanti perlu mencatat aktivitas tingkat
Project/Section yang tidak terkait Task, ubah desain menjadi
`project_activities` atau model activity polymorphic. Jangan memaksakan
semua aktivitas proyek masuk ke tabel Task Activity dengan `task_id`
kosong tanpa rancangan yang jelas.

------------------------------------------------------------------------

## 17. Struktur Route Laravel (Rancangan)

Contoh struktur konseptual; nama route dapat disesuaikan saat
implementasi.

  ---------------------------------------------------------------------------------------------
  Method            URI                                    Tujuan            Akses
  ----------------- -------------------------------------- ----------------- ------------------
  GET               `/dashboard`                           Personal          Auth
                                                           Dashboard         

  GET/PUT           `/profile`                             Profil pengguna   Auth

  GET               `/projects`                            Daftar proyek     Auth

  POST              `/projects`                            Buat proyek       Auth

  GET               `/projects/{project}`                  Detail proyek     Project access

  PUT               `/projects/{project}`                  Ubah proyek       Owner

  POST              `/projects/{project}/archive`          Arsipkan proyek   Owner

  POST              `/projects/{project}/invitations`      Undang anggota    Owner

  POST              `/invitations/{invitation}/accept`     Terima undangan   Invitee

  POST              `/invitations/{invitation}/decline`    Tolak undangan    Invitee

  POST              `/projects/{project}/sections`         Buat Section      Owner

  POST              `/sections/{section}/members`          Tambah anggota    Owner
                                                           Section           

  POST              `/sections/{section}/tasks`            Buat Task         Section
                                                                             member/Owner

  GET               `/tasks/{task}`                        Detail Task       Task access

  PUT               `/tasks/{task}`                        Ubah Task         Authorized user

  POST              `/tasks/{task}/submissions`            Submit Task       Assignee

  GET               `/projects/{project}/reviews`          Review Queue      Owner

  POST              `/submissions/{submission}/approve`    Approve           Owner

  POST              `/submissions/{submission}/revision`   Request Revision  Owner

  GET               `/submissions/{submission}/evidence`   Download evidence Owner/authorized

  DELETE            `/submissions/{submission}/evidence`   Delete evidence   Owner
  ---------------------------------------------------------------------------------------------

------------------------------------------------------------------------

## 18. Rekomendasi Struktur Laravel

``` text
app/
├── Http/
│   ├── Controllers/
│   │   ├── DashboardController.php
│   │   ├── ProjectController.php
│   │   ├── InvitationController.php
│   │   ├── WorkSectionController.php
│   │   ├── TaskController.php
│   │   ├── TaskSubmissionController.php
│   │   └── NotificationController.php
│   └── Requests/
│       ├── StoreProjectRequest.php
│       ├── StoreInvitationRequest.php
│       ├── StoreWorkSectionRequest.php
│       ├── StoreTaskRequest.php
│       └── StoreTaskSubmissionRequest.php
├── Models/
│   ├── User.php
│   ├── Project.php
│   ├── Invitation.php
│   ├── WorkSection.php
│   ├── Task.php
│   ├── TaskSubmission.php
│   ├── TaskComment.php
│   ├── TaskChecklist.php
│   └── TaskActivity.php
├── Policies/
│   ├── ProjectPolicy.php
│   ├── WorkSectionPolicy.php
│   ├── TaskPolicy.php
│   └── TaskSubmissionPolicy.php
├── Services/
│   ├── InvitationService.php
│   ├── TaskSubmissionService.php
│   ├── EvidenceService.php
│   └── ProjectProgressService.php
└── Notifications/
    ├── ProjectInvitationNotification.php
    ├── TaskAssignedNotification.php
    ├── SubmissionSubmittedNotification.php
    └── SubmissionReviewedNotification.php
```

**Prinsip pembagian tanggung jawab:** - Controller menerima request dan
mengembalikan response. - Form Request menangani validasi input. -
Policy menangani otorisasi. - Model mendefinisikan relasi dan perilaku
data sederhana. - Service menangani proses lintas model/storage yang
lebih kompleks. - Blade menangani tampilan, bukan keputusan keamanan.

------------------------------------------------------------------------

## 19. Testing Plan

### 19.1 Functional test

  -----------------------------------------------------------------------
  ID                      Skenario                Hasil yang diharapkan
  ----------------------- ----------------------- -----------------------
  T-01                    Register dengan email   Akun berhasil dibuat
                          baru                    

  T-02                    Register dengan email   Ditolak
                          duplikat                

  T-03                    Create Project          Project dibuat dan
                                                  creator menjadi Owner

  T-04                    Create Project gagal di Tidak ada data
                          tengah proses           membership yang
                                                  setengah tersimpan

  T-05                    Owner mengundang Public Invitation Pending
                          ID valid                dibuat

  T-06                    User mengundang orang   403/ditolak
                          lain tanpa menjadi      
                          Owner                   

  T-07                    Invitee menerima        Membership dibuat satu
                          undangan                kali

  T-08                    Invitee menolak         Status Declined
                          undangan                

  T-09                    Owner membuat Section   Section tersimpan

  T-10                    Owner menambahkan       Section membership
                          anggota Project ke      tersimpan
                          Section                 

  T-11                    Menambahkan non-member  Ditolak
                          Project ke Section      

  T-12                    Member membuat Task     Task tersimpan
                          pada Section miliknya   

  T-13                    Assign Task kepada user Ditolak
                          non-Section Member      

  T-14                    Assignee submit PNG     Submission dibuat dan
                          valid                   Task In Review

  T-15                    Submit JPG/PDF          Ditolak

  T-16                    Submit PNG lebih dari 2 Ditolak
                          MB                      

  T-17                    User bukan Assignee     Ditolak
                          submit Task             

  T-18                    Owner Approve           Submission Approved,
                                                  Task Done

  T-19                    Owner Request Revision  Ditolak
                          tanpa alasan            

  T-20                    Owner Request Revision  Task kembali In
                          dengan alasan           Progress

  T-21                    Assignee mengirim       Submission baru dibuat,
                          revisi                  riwayat lama tetap ada

  T-22                    Member mencoba approve  Ditolak

  T-23                    Owner menghapus bukti   File hilang, metadata
                          approved                tetap ada

  T-24                    User membuka proyek     403/404 sesuai
                          tanpa akses             kebijakan

  T-25                    Personal Dashboard      Hanya menampilkan tugas
                                                  pengguna

  T-26                    Team Dashboard oleh     Menampilkan seluruh
                          Owner                   data proyek

  T-27                    Team Dashboard oleh     Ditolak
                          Member                  

  T-28                    Task In Review dihitung Tidak boleh terjadi
                          sebagai Done            

  T-29                    Project tanpa Task      Tidak terjadi pembagian
                                                  dengan nol

  T-30                    Deadline terlewati dan  Ditandai Overdue
                          Task belum Done         
  -----------------------------------------------------------------------

### 19.2 Non-functional test

-   Respons halaman tetap nyaman pada data proyek yang bertambah.
-   Tampilan responsif pada desktop dan mobile.
-   Upload file gagal dengan pesan yang jelas.
-   File bukti tidak dapat diakses tanpa otorisasi.
-   Query dashboard tidak memicu N+1 berlebihan.
-   Penghapusan file tidak menghapus metadata Submission.
-   Form memiliki validasi server-side.
-   Aksi penting memiliki catatan aktivitas.

------------------------------------------------------------------------

## 20. Tahapan Pengembangan

### Phase 1 --- Foundation

-   Buat project Laravel.
-   Konfigurasi database.
-   Authentication.
-   Profile dan Public User ID.
-   Layout dasar dan navigasi.

### Phase 2 --- Project & Invitation

-   Migration Project.
-   Membership pivot.
-   CRUD Project.
-   Invitation.
-   Accept/Decline.
-   Notification dasar.

### Phase 3 --- Work Section

-   CRUD Section.
-   Section membership.
-   Authorization Owner.
-   Halaman detail Section.

### Phase 4 --- Task Management

-   CRUD Task.
-   Assignee.
-   Priority dan deadline.
-   Status workflow.
-   Personal Task list dan Kanban dasar.

### Phase 5 --- Submission & Review

-   Upload PNG private.
-   Submission history.
-   Approve/Request Revision.
-   Evidence download/delete lifecycle.
-   Notification review.

### Phase 6 --- Dashboard & Analytics

-   Personal Dashboard.
-   Team Dashboard.
-   Progress calculation.
-   Summary cards, tabel, grafik.
-   Activity Log.

### Phase 7 --- Quality & Release

-   Feature tests.
-   Authorization tests.
-   Upload tests.
-   Responsive review.
-   Security review.
-   Seed data/demo.
-   Dokumentasi pengguna.

------------------------------------------------------------------------

## 21. Keputusan yang Masih Perlu Dikonfirmasi

Hal-hal berikut belum perlu menghambat rancangan awal, tetapi harus
diputuskan sebelum fitur terkait dibuat.

  -----------------------------------------------------------------------
  Topik                   Rekomendasi awal        Mengapa perlu
                                                  diputuskan
  ----------------------- ----------------------- -----------------------
  Owner menjadi Assignee  Owner tidak boleh       Menghindari konflik
                          mereview Submission     pengaju dan reviewer
                          sendiri                 

  Menghapus anggota       Owner dapat menghapus   Menjaga integritas
  proyek                  anggota, tetapi riwayat riwayat
                          tetap dipertahankan     

  Menghapus Section       Tolak jika masih ada    Mencegah Task
                          Task aktif; sediakan    kehilangan konteks
                          archive                 

  Task tanpa Assignee     Boleh dibuat sebagai    Menentukan alur
                          Draft/Unassigned atau   pembagian kerja
                          wajib langsung memilih  
                          Assignee                

  Evidence setelah        Default: Owner memilih  Menjaga kendali file
  Approve                 Download then Delete    
                          atau Delete without     
                          Download                

  Evidence retention      Jika Owner memilih Keep Mencegah file menumpuk
                          temporarily, perlu      
                          kebijakan batas waktu   

  Project progress        Rata-rata progres       Pembobotan Section
                          Section yang memiliki   setara
                          Task                    

  Section tanpa Task      Tidak masuk denominator Menghindari pembagian
                          progres Project         nol

  Komentar                Semua Project Member    Mengatur visibilitas
                          atau hanya Section      diskusi
                          Member?                 

  Deadline reminder       Satu hari sebelum       Menentukan jadwal
                          tenggat sebagai default notifikasi
  -----------------------------------------------------------------------

### 21.1 Rekomendasi keputusan MVP

-   Gunakan status `Unassigned` hanya jika memang ingin Task dibuat
    sebelum pembagian; jika tidak, Assignee wajib saat Task dibuat.
-   Jangan menghapus Project/Section/Task secara permanen jika masih ada
    riwayat Submission.
-   Gunakan archive/soft delete untuk menjaga audit trail.
-   Untuk evidence, pertahankan file sampai Owner memilih tindakan. Jika
    memilih menyimpan, tampilkan pengingat bahwa file masih menggunakan
    storage.
-   Gunakan satu reviewer yaitu Owner untuk MVP.
-   Komentar pada Task dibatasi kepada Owner dan anggota Section
    terkait.

------------------------------------------------------------------------

## 22. Checklist Sebelum Mulai Coding

-   [ ] Nama aplikasi dan identitas visual disepakati.
-   [ ] Status Project, Task, Invitation, dan Submission disepakati.
-   [ ] Hak akses Owner, Project Member, dan Section Member disepakati.
-   [ ] Aturan Owner sebagai Assignee/reviewer diputuskan.
-   [ ] Aturan Task tanpa Assignee diputuskan.
-   [ ] Aturan penghapusan anggota dan Section diputuskan.
-   [ ] ERD dan foreign key ditinjau.
-   [ ] Struktur migration direncanakan.
-   [ ] Alur upload dan penghapusan bukti disepakati.
-   [ ] Wireframe dashboard dan halaman utama dibuat.
-   [ ] Komponen tabel, grafik, form, modal, dan empty state ditentukan.
-   [ ] Acceptance criteria tiap fitur ditulis.
-   [ ] Testing authorization disiapkan sejak awal.

------------------------------------------------------------------------

## 23. Catatan Implementasi Penting

1.  **Jangan membangun semua fitur sekaligus.** Selesaikan alur inti
    dari Project → Invitation → Section → Task → Submission → Review
    terlebih dahulu.
2.  **Authorization adalah bagian inti sistem.** Setiap query resource
    harus mempertimbangkan relasi user dengan Project/Section/Task.
3.  **Jangan mempercayai ID dari browser.** Server harus memverifikasi
    bahwa Project, Section, Task, dan Submission saling terhubung dengan
    benar.
4.  **Simpan bukti di private storage.** File hanya dikirim melalui
    endpoint yang melakukan pemeriksaan akses.
5.  **Pisahkan status Task dan Submission.** Task menunjukkan kondisi
    pekerjaan; Submission menunjukkan kondisi satu pengajuan tertentu.
6.  **Riwayat revisi harus append-only.** Buat Submission baru setiap
    kali Assignee mengirim ulang.
7.  **Hapus file bukan record.** Penghapusan evidence hanya menghapus
    file fisik dan memperbarui metadata penghapusan.
8.  **Progress harus punya definisi tunggal.** Gunakan service/helper
    terpusat agar angka pada dashboard dan halaman Project konsisten.
9.  **Grafik harus berasal dari data agregasi yang benar.** Jangan
    menyimpan angka progres yang dapat dihitung ulang kecuali ada alasan
    performa yang kuat.
10. **Mulai dari Blade + Tailwind.** Hindari menambah framework
    frontend/API sebelum kebutuhan MVP benar-benar menuntutnya.

------------------------------------------------------------------------

## 24. Glosarium

  -----------------------------------------------------------------------
  Istilah                             Arti
  ----------------------------------- -----------------------------------
  CRUD                                Create, Read, Update, Delete

  ERD                                 Entity Relationship Diagram

  UML                                 Unified Modeling Language

  MVP                                 Minimum Viable Product

  UI                                  User Interface

  UX                                  User Experience

  Kanban                              Metode visual untuk mengelola alur
                                      kerja berdasarkan status

  Policy                              Mekanisme Laravel untuk otorisasi
                                      aksi terhadap model

  Pivot Table                         Tabel penghubung relasi
                                      many-to-many

  Soft Delete                         Menandai data terhapus tanpa
                                      menghapus record secara fisik

  N+1 Query                           Masalah query berulang akibat
                                      pemuatan relasi yang tidak efisien

  IDOR                                Insecure Direct Object Reference;
                                      akses resource tanpa pemeriksaan
                                      hak akses

  Append-only history                 Riwayat ditambah sebagai record
                                      baru, bukan menimpa data sebelumnya
  -----------------------------------------------------------------------

------------------------------------------------------------------------

**Akhir dokumen.** Dokumen ini merupakan baseline perancangan TaskFlow.
Revisi dapat dilakukan sebelum migration dan implementasi dibuat,
terutama pada keputusan yang tercantum di Bagian 21.
