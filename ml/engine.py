#!/usr/bin/env python3
# -*- coding: utf-8 -*-
"""
InternMatch ML/NLP engine
- CV skill extraction (NLP keyword + lexicon)
- Content-based internship matching (TF-IDF + cosine similarity)

Called from PHP via stdin/stdout JSON.
Falls back is handled in PHP if this fails.
"""

from __future__ import annotations

import json
import re
import sys
from pathlib import Path
from typing import Any

# Ensure UTF-8 on Windows consoles
try:
    sys.stdout.reconfigure(encoding="utf-8", errors="replace")
    sys.stderr.reconfigure(encoding="utf-8", errors="replace")
except Exception:
    pass

SKILL_LEXICON = [
    ("javascript", "JavaScript"),
    ("typescript", "TypeScript"),
    ("node.js", "Node.js"),
    ("nodejs", "Node.js"),
    ("react", "React"),
    ("vue", "Vue"),
    ("angular", "Angular"),
    ("php", "PHP"),
    ("laravel", "Laravel"),
    ("python", "Python"),
    ("java", "Java"),
    ("c++", "C++"),
    ("c#", "C#"),
    ("sql", "SQL"),
    ("mysql", "MySQL"),
    ("postgresql", "PostgreSQL"),
    ("mongodb", "MongoDB"),
    ("html", "HTML"),
    ("css", "CSS"),
    ("git", "Git"),
    ("aws", "AWS"),
    ("docker", "Docker"),
    ("linux", "Linux"),
    ("apis", "APIs"),
    ("api", "APIs"),
    ("rest", "REST"),
    ("figma", "Figma"),
    ("ui design", "UI Design"),
    ("ux", "UX"),
    ("user research", "User Research"),
    ("prototyping", "Prototyping"),
    ("power bi", "Power BI"),
    ("excel", "Excel"),
    ("data analysis", "Data Analysis"),
    ("data visualization", "Data Visualization"),
    ("machine learning", "Machine Learning"),
    ("nlp", "NLP"),
    ("natural language processing", "NLP"),
    ("deep learning", "Deep Learning"),
    ("tensorflow", "TensorFlow"),
    ("pytorch", "PyTorch"),
    ("scikit-learn", "Scikit-learn"),
    ("pandas", "Pandas"),
    ("numpy", "NumPy"),
    ("agile", "Agile"),
    ("scrum", "Scrum"),
    ("communication", "Communication"),
    ("problem solving", "Problem Solving"),
    ("flutter", "Flutter"),
    ("kotlin", "Kotlin"),
    ("swift", "Swift"),
    ("firebase", "Firebase"),
    ("azure", "Azure"),
    ("gcp", "GCP"),
    ("kubernetes", "Kubernetes"),
    ("ci/cd", "CI/CD"),
    ("selenium", "Selenium"),
    ("junit", "JUnit"),
]

STOPWORDS = {
    "the",
    "a",
    "an",
    "and",
    "or",
    "of",
    "to",
    "in",
    "on",
    "for",
    "with",
    "by",
    "is",
    "are",
    "was",
    "were",
    "be",
    "been",
    "as",
    "at",
    "from",
    "that",
    "this",
    "it",
    "we",
    "you",
    "they",
    "i",
    "my",
    "our",
    "your",
    "their",
    "will",
    "can",
    "have",
    "has",
    "had",
    "not",
    "but",
    "if",
    "about",
    "into",
    "over",
    "under",
    "using",
    "use",
    "used",
    "work",
    "working",
    "experience",
    "experiences",
    "university",
    "student",
    "internship",
    "intern",
    "cv",
    "resume",
    "skills",
    "education",
    "project",
    "projects",
    "team",
    "strong",
    "good",
    "ability",
}


def read_input() -> dict[str, Any]:
    raw = sys.stdin.read()
    if not raw.strip():
        return {}
    return json.loads(raw)


def extract_text_from_file(path: str) -> str:
    p = Path(path)
    if not p.is_file():
        return ""

    ext = p.suffix.lower()

    if ext == ".txt":
        return p.read_text(encoding="utf-8", errors="ignore")

    if ext == ".pdf":
        try:
            from pypdf import PdfReader

            reader = PdfReader(str(p))
            parts = []
            for page in reader.pages:
                parts.append(page.extract_text() or "")
            return "\n".join(parts)
        except Exception:
            # Binary scrape fallback
            data = p.read_bytes()
            try:
                return data.decode("utf-8", errors="ignore")
            except Exception:
                return data.decode("latin-1", errors="ignore")

    # doc/docx best-effort
    data = p.read_bytes()
    return data.decode("utf-8", errors="ignore")


def normalize_text(text: str) -> str:
    text = text.replace("\x00", " ")
    text = re.sub(r"\s+", " ", text)
    return text.strip()


def tokenize(text: str) -> list[str]:
    text = text.lower()
    text = re.sub(r"[^a-z0-9+#.\s\-]", " ", text)
    tokens = re.findall(r"[a-z0-9+#.]{2,}", text)
    return [t for t in tokens if t not in STOPWORDS]


def extract_skills(text: str) -> list[str]:
    lower = text.lower()
    found: dict[str, bool] = {}

    # Longer phrases first
    lexicon = sorted(SKILL_LEXICON, key=lambda x: len(x[0]), reverse=True)

    for needle, label in lexicon:
        # Word-ish boundary for short tokens
        if len(needle) <= 3:
            pat = r"(?<![a-z0-9])" + re.escape(needle) + r"(?![a-z0-9])"
            if re.search(pat, lower):
                found[label] = True
        else:
            if needle in lower:
                found[label] = True

    return list(found.keys())


def top_keywords(text: str, limit: int = 12) -> list[str]:
    tokens = tokenize(text)
    freq: dict[str, int] = {}

    for t in tokens:
        if t in {s[0] for s in SKILL_LEXICON}:
            continue
        if len(t) < 3:
            continue
        freq[t] = freq.get(t, 0) + 1

    ranked = sorted(freq.items(), key=lambda x: (-x[1], x[0]))
    return [w for w, _ in ranked[:limit]]


def summarize(text: str, skills: list[str]) -> str:
    if skills:
        return "NLP detected skills: " + ", ".join(skills[:10])

    kw = top_keywords(text, 6)
    if kw:
        return "Key terms: " + ", ".join(kw)

    return "No strong skill signals detected"


def analyze(payload: dict[str, Any]) -> dict[str, Any]:
    text = payload.get("text") or ""
    file_path = payload.get("file") or ""

    if file_path:
        file_text = extract_text_from_file(file_path)
        if len(file_text) > len(text):
            text = file_text

    text = normalize_text(text)
    skills = extract_skills(text)
    keywords = top_keywords(text)

    return {
        "ok": True,
        "method": "python-nlp",
        "skills": skills,
        "keywords": keywords,
        "summary": summarize(text, skills),
        "text_preview": text[:1500],
        "char_count": len(text),
    }


def build_student_doc(profile: dict[str, Any]) -> str:
    parts = [
        profile.get("major") or "",
        profile.get("interests") or "",
        profile.get("cv_text") or "",
        " ".join(profile.get("skills") or []),
    ]
    return normalize_text(" ".join(parts))


def build_job_doc(job: dict[str, Any]) -> str:
    skills = job.get("skills") or []
    parts = [
        job.get("title") or "",
        job.get("category") or "",
        job.get("description") or "",
        job.get("requirements") or "",
        " ".join(skills),
    ]
    return normalize_text(" ".join(parts))


def skill_overlap_score(
    student_skills: list[str],
    job_skills: list[str],
) -> tuple[float, list[str]]:
    sset = {s.lower() for s in student_skills}
    matched = []

    for js in job_skills:
        if js.lower() in sset:
            matched.append(js)

    if not job_skills:
        return 55.0, matched

    return round(100.0 * len(matched) / max(1, len(job_skills)), 2), matched


def recommend(payload: dict[str, Any]) -> dict[str, Any]:
    try:
        from sklearn.feature_extraction.text import TfidfVectorizer
        from sklearn.metrics.pairwise import cosine_similarity
    except Exception as exc:
        return {"ok": False, "error": f"sklearn unavailable: {exc}"}

    profile = payload.get("student") or {}
    jobs = payload.get("internships") or []
    student_skills = list(profile.get("skills") or [])

    # Enrich skills from CV text if present
    cv_text = profile.get("cv_text") or ""
    for sk in extract_skills(cv_text):
        if sk not in student_skills:
            student_skills.append(sk)

    student_doc = build_student_doc({**profile, "skills": student_skills})

    if not jobs:
        return {
            "ok": True,
            "method": "tfidf-cosine",
            "matches": [],
            "skills_used": student_skills,
        }

    job_docs = [build_job_doc(j) for j in jobs]
    corpus = [student_doc] + job_docs

    vectorizer = TfidfVectorizer(
        lowercase=True,
        stop_words="english",
        ngram_range=(1, 2),
        min_df=1,
        max_features=4000,
    )

    try:
        matrix = vectorizer.fit_transform(corpus)
    except ValueError:
        # Empty vocabulary
        matrix = None

    matches = []

    for idx, job in enumerate(jobs):
        job_skills = list(job.get("skills") or [])
        skill_score, matched = skill_overlap_score(student_skills, job_skills)

        if matrix is not None:
            sim = float(
                cosine_similarity(
                    matrix[0:1],
                    matrix[idx + 1 : idx + 2],
                )[0][0]
            )
            tfidf_score = round(max(0.0, min(1.0, sim)) * 100.0, 2)
        else:
            tfidf_score = 40.0

        # Academic / interest proxies from PHP still useful; light boosts here
        gpa = float(profile.get("gpa") or 0)
        completion = float(profile.get("profile_completion") or 0)
        experience_score = min(
            100.0,
            round(40 + min(15.0, gpa * 3.5) + completion * 0.35, 2),
        )

        interests = [
            i.strip().lower()
            for i in re.split(r"[,;|]", profile.get("interests") or "")
            if i.strip()
        ]
        hay = (
            (job.get("category") or "")
            + " "
            + (job.get("title") or "")
            + " "
            + (job.get("description") or "")
        )
        hay = hay.lower()
        interest_hits = sum(1 for i in interests if i and i in hay)
        major = (profile.get("major") or "").lower()
        interest_score = min(
            100.0,
            round(50 + interest_hits * 18 + (15 if major and major in hay else 0), 2),
        )

        # Blend: TF-IDF NLP similarity + skill overlap + profile
        match_score = round(
            tfidf_score * 0.40
            + skill_score * 0.35
            + experience_score * 0.15
            + interest_score * 0.10,
            2,
        )
        match_score = max(35.0, min(99.0, match_score))

        if matched:
            explanation = f"ML match (TF-IDF+skills): {', '.join(matched[:6])}"
        else:
            explanation = f"ML semantic similarity {tfidf_score:.0f}% with profile/CV"

        matches.append(
            {
                "internship_id": int(job.get("id")),
                "match_score": match_score,
                "skill_score": skill_score,
                "experience_score": experience_score,
                "interest_score": interest_score,
                "tfidf_score": tfidf_score,
                "explanation": explanation,
            }
        )

    matches.sort(key=lambda m: m["match_score"], reverse=True)

    return {
        "ok": True,
        "method": "tfidf-cosine+skills",
        "skills_used": student_skills,
        "matches": matches,
    }


def main() -> int:
    try:
        payload = read_input()
    except json.JSONDecodeError as exc:
        print(json.dumps({"ok": False, "error": f"invalid json: {exc}"}))
        return 1

    action = (payload.get("action") or "analyze").lower()

    if action == "analyze":
        result = analyze(payload)
    elif action == "recommend":
        result = recommend(payload)
    else:
        result = {"ok": False, "error": f"unknown action: {action}"}

    print(json.dumps(result, ensure_ascii=False))
    return 0 if result.get("ok") else 1


if __name__ == "__main__":
    raise SystemExit(main())
