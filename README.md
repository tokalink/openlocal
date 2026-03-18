# Laravel AI Gateway & RAG

Laravel AI Gateway adalah proxy cerdas yang bertindak sebagai *drop-in replacement* untuk OpenAI API. Anda bisa mengarahkan aplikasi klien OpenAI apapun (seperti LobeChat, Chatbox, LangChain, dll) ke alamat gateway ini. Gateway akan meneruskan request Anda (termasuk *Chat Completions* dan *Embeddings*) ke berbagai backend LLM lokal (seperti Ollama atau vLLM) yang telah dikonfigurasi melalui database.

Gateway ini juga mendukung **Model Masking** (menyembunyikan nama model asli dari pengguna) dan **RAG (Retrieval-Augmented Generation)** bawaan untuk menambahkan konteks dari *Vector Database* (Qdrant) secara otomatis.

---

## Autentikasi

Semua API di bawah endpoint `/api/v1` dilindungi oleh **API Key Auth**. Anda harus mengirimkan *header* `Authorization` layaknya API OpenAI asli:

```http
Authorization: Bearer sk-your-api-key-here
```

API Key ini dikelola di database MySQL Anda pada tabel `api_keys`.

---

## 1. Menampilkan Daftar Model Tersedia

Mendapatkan daftar model alias (*Masked Models*) yang aktif dan bisa digunakan oleh user.

**Endpoint:** `GET /api/v1/models`

**Contoh cURL:**
```bash
curl http://localhost:8000/api/v1/models \
  -H "Authorization: Bearer sk-your-api-key-here"
```

---

## 2. Chat Completions

Membuat balasan chat dari LLM. Endpoint ini mendukung parameter-parameter standar OpenAI seperti `temperature`, `stream`, dll.

**Endpoint:** `POST /api/v1/chat/completions`

**Contoh cURL:**
```bash
curl http://localhost:8000/api/v1/chat/completions \
  -H "Content-Type: application/json" \
  -H "Authorization: Bearer sk-your-api-key-here" \
  -d '{
    "model": "company-smart-ai",
    "messages": [
      {
        "role": "system",
        "content": "You are a helpful assistant."
      },
      {
        "role": "user",
        "content": "Hai, siapa kamu?"
      }
    ],
    "stream": false,
    "temperature": 0.7
  }'
```

---

## 3. Fitur Embeddings

Membuat vektor embeddings (representasi numerikal dari teks) untuk keperluan pencarian *similarity*, Machine Learning, dll. Format requestnya persis seperti API Embeddings milik OpenAI. 

Properti `input` dapat berupa *string* tunggal, ataupun *array of strings* jika ingin memproses banyak teks sekaligus.

**Endpoint:** `POST /api/v1/embeddings`

**Contoh Request (Input String Tunggal):**
```bash
curl http://localhost:8000/api/v1/embeddings \
  -H "Content-Type: application/json" \
  -H "Authorization: Bearer sk-your-api-key-here" \
  -d '{
    "model": "nomic-embed-text",
    "input": "Teks ini akan diubah menjadi array angka vektor."
  }'
```

**Contoh Request (Input Array String / Multi-teks):**
```bash
curl http://localhost:8000/api/v1/embeddings \
  -H "Content-Type: application/json" \
  -H "Authorization: Bearer sk-your-api-key-here" \
  -d '{
    "model": "nomic-embed-text",
    "input": [
      "Dokumen pertama tentang keuangan perusahaan.",
      "Dokumen kedua berisi laporan tahunan."
    ]
  }'
```

**Contoh Format JSON Response:**
```json
{
  "object": "list",
  "data": [
    {
      "object": "embedding",
      "embedding": [
        0.0023064255,
        -0.009327292,
        -0.0028842222
      ],
      "index": 0
    }
  ],
  "model": "nomic-embed-text",
  "usage": {
    "prompt_tokens": 8,
    "total_tokens": 8
  }
}
```

---

## 4. Ingest Data untuk RAG (Simpan ke Qdrant)

Jika Anda ingin menyimpan data ke dalam Qdrant Vector DB untuk digunakan oleh RAG, Anda harus menggunakan endpoint khusus `/api/v1/ingest`. (Catat: Endpoint `/v1/embeddings` di atas hanya mengembalikan nilai vektor, **tidak** menyimpannya otomatis ke Qdrant, sesuai standar spesifikasi OpenAI).

Endpoint `/v1/ingest` akan secara otomatis memecah (*chunking*) teks panjang Anda, melakukan *embedding*, dan menyimpannya ke Qdrant.

**Endpoint:** `POST /api/v1/ingest`

**Contoh Request:**
```bash
curl http://localhost:8000/api/v1/ingest \
  -H "Content-Type: application/json" \
  -H "Authorization: Bearer sk-your-api-key-here" \
  -d '{
    "model": "nomic-embed-text",
    "text": "Laravel AI Gateway sangat powerful. Dibuat menggunakan algoritma routing dinamis yang bisa mendistribusikan request ke Ollama atau vLLM.",
    "source": "dokumentasi-internal"
  }'
```

**Format Response:**
```json
{
  "status": "success",
  "message": "Successfully ingested 1 vector chunks into Qdrant.",
  "chunks_processed": 1
}
```

---

## Konfigurasi Server LLM Dinamis (Database)

Tidak perlu mengubah `.env` untuk mendaftarkan server Ollama/vLLM baru. Gunakan tabel `ai_models` di database:

| id | name (alias yang user lihat) | model_name (nama asli backend) | provider | host_url | is_active |
|---|---|---|---|---|---|
| 1 | `company-smart-ai` | `llama3:8b` | `ollama` | `http://127.0.0.1:11434/v1` | 1 |
| 2 | `gpt-4o-proxy` | `gpt-4o` | `vllm` | `https://z.ai/v1` | 1 |
| 3 | `nomic-embed-text` | `nomic-embed-text` | `ollama` | `http://127.0.0.1:11434/v1` | 1 |
