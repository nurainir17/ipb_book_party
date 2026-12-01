--
-- PostgreSQL database dump
--

\restrict BOCauA7O224sQpaigxDNosgbMLrUChohHBs9wbfcRbhkB1FlPOCrrmZHv9Boku2

-- Dumped from database version 18.4
-- Dumped by pg_dump version 18.4

-- Started on 2026-12-01 15:05:42

SET statement_timeout = 0;
SET lock_timeout = 0;
SET idle_in_transaction_session_timeout = 0;
SET transaction_timeout = 0;
SET client_encoding = 'UTF8';
SET standard_conforming_strings = on;
SELECT pg_catalog.set_config('search_path', '', false);
SET check_function_bodies = false;
SET xmloption = content;
SET client_min_messages = warning;
SET row_security = off;

SET default_tablespace = '';

SET default_table_access_method = heap;

--
-- TOC entry 221 (class 1259 OID 16985)
-- Name: admin; Type: TABLE; Schema: public; Owner: postgres
--

CREATE TABLE public.admin (
    memberid character varying(10) NOT NULL,
    divisiid character varying(10) NOT NULL
);


ALTER TABLE public.admin OWNER TO postgres;

--
-- TOC entry 224 (class 1259 OID 17023)
-- Name: buku; Type: TABLE; Schema: public; Owner: postgres
--

CREATE TABLE public.buku (
    bukuid character varying(10) NOT NULL,
    judulbuku character varying(200) NOT NULL,
    cover character varying(255)
);


ALTER TABLE public.buku OWNER TO postgres;

--
-- TOC entry 220 (class 1259 OID 16978)
-- Name: divisi; Type: TABLE; Schema: public; Owner: postgres
--

CREATE TABLE public.divisi (
    divisiid character varying(10) NOT NULL,
    namadivisi character varying(50) NOT NULL
);


ALTER TABLE public.divisi OWNER TO postgres;

--
-- TOC entry 226 (class 1259 OID 17056)
-- Name: kelompok; Type: TABLE; Schema: public; Owner: postgres
--

CREATE TABLE public.kelompok (
    kelompokid character varying(10) NOT NULL,
    weekreadid character varying(10) NOT NULL,
    memberid character varying(10) NOT NULL,
    adminid character varying(10) NOT NULL,
    namakelompok character varying(50) NOT NULL
);


ALTER TABLE public.kelompok OWNER TO postgres;

--
-- TOC entry 229 (class 1259 OID 17105)
-- Name: kolaborasi; Type: TABLE; Schema: public; Owner: postgres
--

CREATE TABLE public.kolaborasi (
    kolaborasiid character varying(10) NOT NULL,
    eksternalid character varying(10) NOT NULL,
    adminid character varying(10) NOT NULL,
    bentuk_kolaborasi character varying(50) NOT NULL,
    link_dokumentasi text
);


ALTER TABLE public.kolaborasi OWNER TO postgres;

--
-- TOC entry 219 (class 1259 OID 16969)
-- Name: member; Type: TABLE; Schema: public; Owner: postgres
--

CREATE TABLE public.member (
    memberid character varying(10) NOT NULL,
    namamember character varying(100) NOT NULL,
    email character varying(254)
);


ALTER TABLE public.member OWNER TO postgres;

--
-- TOC entry 227 (class 1259 OID 17081)
-- Name: partisipasi; Type: TABLE; Schema: public; Owner: postgres
--

CREATE TABLE public.partisipasi (
    memberid character varying(10) NOT NULL,
    weekreadid character varying(10) NOT NULL
);


ALTER TABLE public.partisipasi OWNER TO postgres;

--
-- TOC entry 228 (class 1259 OID 17098)
-- Name: pihak_eksternal; Type: TABLE; Schema: public; Owner: postgres
--

CREATE TABLE public.pihak_eksternal (
    eksternalid character varying(10) NOT NULL,
    namaeksternal character varying(150) NOT NULL
);


ALTER TABLE public.pihak_eksternal OWNER TO postgres;

--
-- TOC entry 225 (class 1259 OID 17030)
-- Name: review; Type: TABLE; Schema: public; Owner: postgres
--

CREATE TABLE public.review (
    reviewid character varying(10) NOT NULL,
    weekreadid character varying(10) NOT NULL,
    memberid character varying(10) NOT NULL,
    bukuid character varying(10) NOT NULL,
    isireview text
);


ALTER TABLE public.review OWNER TO postgres;

--
-- TOC entry 223 (class 1259 OID 17010)
-- Name: sesi_kegiatan; Type: TABLE; Schema: public; Owner: postgres
--

CREATE TABLE public.sesi_kegiatan (
    weekreadid character varying(10) NOT NULL,
    kegiatanid character varying(10) NOT NULL,
    jeniskegiatan character varying(50) NOT NULL
);


ALTER TABLE public.sesi_kegiatan OWNER TO postgres;

--
-- TOC entry 222 (class 1259 OID 17002)
-- Name: weekly_reading; Type: TABLE; Schema: public; Owner: postgres
--

CREATE TABLE public.weekly_reading (
    weekreadid character varying(10) NOT NULL,
    tanggal date NOT NULL,
    lokasi character varying(150) NOT NULL,
    link_dokumentasi text
);


ALTER TABLE public.weekly_reading OWNER TO postgres;

--
-- TOC entry 5083 (class 0 OID 16985)
-- Dependencies: 221
-- Data for Name: admin; Type: TABLE DATA; Schema: public; Owner: postgres
--

COPY public.admin (memberid, divisiid) FROM stdin;
MBR001	DIV04
MBR002	DIV01
MBR003	DIV02
MBR004	DIV03
MBR005	DIV05
\.


--
-- TOC entry 5086 (class 0 OID 17023)
-- Dependencies: 224
-- Data for Name: buku; Type: TABLE DATA; Schema: public; Owner: postgres
--

COPY public.buku (bukuid, judulbuku, cover) FROM stdin;
BK001	Laut Bercerita - Leila S. Chudori	https://www.gramedia.com/blog/content/images/2026/09/laut-bercerita.jpg
BK002	Filosofi Teras - Henry Manampiring	https://encrypted-tbn0.gstatic.com/images?q=tbn:ANd9GcRf8-6HMcIJ745Q42l26L8RotDt5qfc-rNzRzuzZVAIsg&s
BK003	Atomic Habits - James Clear	https://encrypted-tbn0.gstatic.com/images?q=tbn:ANd9GcTYFbDpTGP-Vc-Ucny_MDgI6qV7K2iJm0B_gokp_owdRg&s
BK004	Bumi Manusia - Pramoedya Ananta Toer	https://cdn.gramedia.com/uploads/product-metas/zmr2-dac-e.jpg
BK005	Pulang - Tere Liye	https://encrypted-tbn0.gstatic.com/images?q=tbn:ANd9GcQcZCuFhFBSrQwSbKEOajnXUxb3P3rQAEBpL0woqbWy6w&s
\.


--
-- TOC entry 5082 (class 0 OID 16978)
-- Dependencies: 220
-- Data for Name: divisi; Type: TABLE DATA; Schema: public; Owner: postgres
--

COPY public.divisi (divisiid, namadivisi) FROM stdin;
DIV01	Event Planner
DIV02	Media Creative
DIV03	External Relations
DIV04	Koordinator Utama
DIV05	Sekretaris dan Bendahara
\.


--
-- TOC entry 5088 (class 0 OID 17056)
-- Dependencies: 226
-- Data for Name: kelompok; Type: TABLE DATA; Schema: public; Owner: postgres
--

COPY public.kelompok (kelompokid, weekreadid, memberid, adminid, namakelompok) FROM stdin;
KLP01	WR001	MBR006	MBR002	Kelompok Fiksi Sejarah
KLP02	WR001	MBR007	MBR001	Kelompok Self-Improvement
KLP03	WR002	MBR008	MBR002	Kelompok Non-Fiksi
KLP04	WR003	MBR009	MBR003	Kelompok Sastra Nusantara
KLP05	WR004	MBR010	MBR004	Kelompok Diskusi Umum
\.


--
-- TOC entry 5091 (class 0 OID 17105)
-- Dependencies: 229
-- Data for Name: kolaborasi; Type: TABLE DATA; Schema: public; Owner: postgres
--

COPY public.kolaborasi (kolaborasiid, eksternalid, adminid, bentuk_kolaborasi, link_dokumentasi) FROM stdin;
KOL01	EKS01	MBR004	Komunitas Mitra Menggambar & Literasi	\N
KOL02	EKS02	MBR004	Diskusi Bedah Buku Bersama	\N
KOL03	EKS03	MBR004	Kolaborasi Literasi Sains	\N
KOL04	EKS04	MBR001	Pengisi Sesi Proker Literasi Fakultas	\N
KOL05	EKS05	MBR004	Narasumber Creative Insight Session	\N
\.


--
-- TOC entry 5081 (class 0 OID 16969)
-- Dependencies: 219
-- Data for Name: member; Type: TABLE DATA; Schema: public; Owner: postgres
--

COPY public.member (memberid, namamember, email) FROM stdin;
MBR001	Alya Rahmawati	alya.rahma@apps.ipb.ac.id
MBR002	Bima Sakti Putra	bima.sakti@apps.ipb.ac.id
MBR003	Citra Dewi Lestari	citra.dewi@apps.ipb.ac.id
MBR004	Dimas Anggara	dimas.anggara@apps.ipb.ac.id
MBR005	Eka Putri Nuraini	eka.putri@apps.ipb.ac.id
MBR006	Fajar Nugroho	fajar.nugroho@gmail.com
MBR007	Gita Permatasari	gita.permata@gmail.com
MBR008	Hendra Wijaya	hendra.wijaya@gmail.com
MBR009	Indah Kusuma	indah.kusuma@gmail.com
MBR010	Joko Prasetyo	joko.prasetyo@gmail.com
\.


--
-- TOC entry 5089 (class 0 OID 17081)
-- Dependencies: 227
-- Data for Name: partisipasi; Type: TABLE DATA; Schema: public; Owner: postgres
--

COPY public.partisipasi (memberid, weekreadid) FROM stdin;
MBR006	WR001
MBR007	WR001
MBR008	WR002
MBR009	WR003
MBR010	WR004
\.


--
-- TOC entry 5090 (class 0 OID 17098)
-- Dependencies: 228
-- Data for Name: pihak_eksternal; Type: TABLE DATA; Schema: public; Owner: postgres
--

COPY public.pihak_eksternal (eksternalid, namaeksternal) FROM stdin;
EKS01	Bogor Doodle Art
EKS02	Aksaraya Semesta
EKS03	Bogor Science Club (BSC)
EKS04	BEM Faperta IPB
EKS05	BEM KM IPB (Bogor Book Fair 2026)
\.


--
-- TOC entry 5087 (class 0 OID 17030)
-- Dependencies: 225
-- Data for Name: review; Type: TABLE DATA; Schema: public; Owner: postgres
--

COPY public.review (reviewid, weekreadid, memberid, bukuid, isireview) FROM stdin;
REV001	WR001	MBR006	BK001	Novel sejarah yang sangat menyentuh tentang perjuangan aktivis 1998 dan kehilangan keluarga.
REV002	WR001	MBR007	BK002	Buku pengantar stoisisme yang praktis untuk mengelola emosi sehari-hari di era modern.
REV004	WR003	MBR009	BK001	Sudut pandang berbeda mengenai persahabatan dan pengkhianatan yang sangat emosional.
\.


--
-- TOC entry 5085 (class 0 OID 17010)
-- Dependencies: 223
-- Data for Name: sesi_kegiatan; Type: TABLE DATA; Schema: public; Owner: postgres
--

COPY public.sesi_kegiatan (weekreadid, kegiatanid, jeniskegiatan) FROM stdin;
WR001	SES01	Silent Read
WR001	SES02	Review Buku
WR001	SES03	Surprise Activity
WR002	SES01	Silent Read
WR002	SES02	Out of the Box QnA & Review
\.


--
-- TOC entry 5084 (class 0 OID 17002)
-- Dependencies: 222
-- Data for Name: weekly_reading; Type: TABLE DATA; Schema: public; Owner: postgres
--

COPY public.weekly_reading (weekreadid, tanggal, lokasi, link_dokumentasi) FROM stdin;
WR002	2026-09-13	Kebun Raya Bogor - Area Danau Gunting	\N
WR003	2026-09-20	Perpustakaan Pusat IPB Dramaga	\N
WR004	2026-09-27	Taman Kencana Bogor	\N
WR001	2026-12-06	Taman Koleksi IPB Baranangsiang	\N
WR05	2026-11-28	Gedung Mandiri Innopreneurship, IPB	https://drive.google.com/drive/folders/1jXNchOVohgzRYK5n339CmpM4X_1Ri-qA
\.


--
-- TOC entry 4902 (class 2606 OID 16991)
-- Name: admin admin_pkey; Type: CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.admin
    ADD CONSTRAINT admin_pkey PRIMARY KEY (memberid);


--
-- TOC entry 4909 (class 2606 OID 17029)
-- Name: buku buku_pkey; Type: CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.buku
    ADD CONSTRAINT buku_pkey PRIMARY KEY (bukuid);


--
-- TOC entry 4900 (class 2606 OID 16984)
-- Name: divisi divisi_pkey; Type: CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.divisi
    ADD CONSTRAINT divisi_pkey PRIMARY KEY (divisiid);


--
-- TOC entry 4914 (class 2606 OID 17065)
-- Name: kelompok kelompok_pkey; Type: CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.kelompok
    ADD CONSTRAINT kelompok_pkey PRIMARY KEY (kelompokid);


--
-- TOC entry 4920 (class 2606 OID 17113)
-- Name: kolaborasi kolaborasi_pkey; Type: CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.kolaborasi
    ADD CONSTRAINT kolaborasi_pkey PRIMARY KEY (kolaborasiid);


--
-- TOC entry 4896 (class 2606 OID 16977)
-- Name: member member_email_key; Type: CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.member
    ADD CONSTRAINT member_email_key UNIQUE (email);


--
-- TOC entry 4898 (class 2606 OID 16975)
-- Name: member member_pkey; Type: CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.member
    ADD CONSTRAINT member_pkey PRIMARY KEY (memberid);


--
-- TOC entry 4916 (class 2606 OID 17087)
-- Name: partisipasi partisipasi_pkey; Type: CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.partisipasi
    ADD CONSTRAINT partisipasi_pkey PRIMARY KEY (memberid, weekreadid);


--
-- TOC entry 4918 (class 2606 OID 17104)
-- Name: pihak_eksternal pihak_eksternal_pkey; Type: CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.pihak_eksternal
    ADD CONSTRAINT pihak_eksternal_pkey PRIMARY KEY (eksternalid);


--
-- TOC entry 4912 (class 2606 OID 17040)
-- Name: review review_pkey; Type: CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.review
    ADD CONSTRAINT review_pkey PRIMARY KEY (reviewid);


--
-- TOC entry 4907 (class 2606 OID 17017)
-- Name: sesi_kegiatan sesi_kegiatan_pkey; Type: CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.sesi_kegiatan
    ADD CONSTRAINT sesi_kegiatan_pkey PRIMARY KEY (weekreadid, kegiatanid);


--
-- TOC entry 4905 (class 2606 OID 17009)
-- Name: weekly_reading weekly_reading_pkey; Type: CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.weekly_reading
    ADD CONSTRAINT weekly_reading_pkey PRIMARY KEY (weekreadid);


--
-- TOC entry 4910 (class 1259 OID 17124)
-- Name: idx_review_buku; Type: INDEX; Schema: public; Owner: postgres
--

CREATE INDEX idx_review_buku ON public.review USING btree (bukuid);


--
-- TOC entry 4903 (class 1259 OID 17125)
-- Name: idx_weekly_tanggal; Type: INDEX; Schema: public; Owner: postgres
--

CREATE INDEX idx_weekly_tanggal ON public.weekly_reading USING btree (tanggal);


--
-- TOC entry 4921 (class 2606 OID 16997)
-- Name: admin admin_divisiid_fkey; Type: FK CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.admin
    ADD CONSTRAINT admin_divisiid_fkey FOREIGN KEY (divisiid) REFERENCES public.divisi(divisiid);


--
-- TOC entry 4922 (class 2606 OID 16992)
-- Name: admin admin_memberid_fkey; Type: FK CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.admin
    ADD CONSTRAINT admin_memberid_fkey FOREIGN KEY (memberid) REFERENCES public.member(memberid) ON DELETE CASCADE;


--
-- TOC entry 4927 (class 2606 OID 17076)
-- Name: kelompok kelompok_adminid_fkey; Type: FK CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.kelompok
    ADD CONSTRAINT kelompok_adminid_fkey FOREIGN KEY (adminid) REFERENCES public.admin(memberid);


--
-- TOC entry 4928 (class 2606 OID 17071)
-- Name: kelompok kelompok_memberid_fkey; Type: FK CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.kelompok
    ADD CONSTRAINT kelompok_memberid_fkey FOREIGN KEY (memberid) REFERENCES public.member(memberid);


--
-- TOC entry 4929 (class 2606 OID 17066)
-- Name: kelompok kelompok_weekreadid_fkey; Type: FK CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.kelompok
    ADD CONSTRAINT kelompok_weekreadid_fkey FOREIGN KEY (weekreadid) REFERENCES public.weekly_reading(weekreadid);


--
-- TOC entry 4932 (class 2606 OID 17119)
-- Name: kolaborasi kolaborasi_adminid_fkey; Type: FK CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.kolaborasi
    ADD CONSTRAINT kolaborasi_adminid_fkey FOREIGN KEY (adminid) REFERENCES public.admin(memberid);


--
-- TOC entry 4933 (class 2606 OID 17114)
-- Name: kolaborasi kolaborasi_eksternalid_fkey; Type: FK CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.kolaborasi
    ADD CONSTRAINT kolaborasi_eksternalid_fkey FOREIGN KEY (eksternalid) REFERENCES public.pihak_eksternal(eksternalid);


--
-- TOC entry 4930 (class 2606 OID 17088)
-- Name: partisipasi partisipasi_memberid_fkey; Type: FK CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.partisipasi
    ADD CONSTRAINT partisipasi_memberid_fkey FOREIGN KEY (memberid) REFERENCES public.member(memberid);


--
-- TOC entry 4931 (class 2606 OID 17093)
-- Name: partisipasi partisipasi_weekreadid_fkey; Type: FK CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.partisipasi
    ADD CONSTRAINT partisipasi_weekreadid_fkey FOREIGN KEY (weekreadid) REFERENCES public.weekly_reading(weekreadid);


--
-- TOC entry 4924 (class 2606 OID 17051)
-- Name: review review_bukuid_fkey; Type: FK CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.review
    ADD CONSTRAINT review_bukuid_fkey FOREIGN KEY (bukuid) REFERENCES public.buku(bukuid);


--
-- TOC entry 4925 (class 2606 OID 17046)
-- Name: review review_memberid_fkey; Type: FK CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.review
    ADD CONSTRAINT review_memberid_fkey FOREIGN KEY (memberid) REFERENCES public.member(memberid);


--
-- TOC entry 4926 (class 2606 OID 17041)
-- Name: review review_weekreadid_fkey; Type: FK CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.review
    ADD CONSTRAINT review_weekreadid_fkey FOREIGN KEY (weekreadid) REFERENCES public.weekly_reading(weekreadid);


--
-- TOC entry 4923 (class 2606 OID 17018)
-- Name: sesi_kegiatan sesi_kegiatan_weekreadid_fkey; Type: FK CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.sesi_kegiatan
    ADD CONSTRAINT sesi_kegiatan_weekreadid_fkey FOREIGN KEY (weekreadid) REFERENCES public.weekly_reading(weekreadid) ON DELETE CASCADE;


-- Completed on 2026-12-01 15:05:42

--
-- PostgreSQL database dump complete
--

\unrestrict BOCauA7O224sQpaigxDNosgbMLrUChohHBs9wbfcRbhkB1FlPOCrrmZHv9Boku2

