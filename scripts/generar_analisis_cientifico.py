"""analisis estadistico y generacion de graficos cientificos desde datos reales del bloque 8."""

from __future__ import annotations

import csv
import json
from collections import defaultdict
from pathlib import Path
from typing import Any

import matplotlib
matplotlib.use("Agg")
import matplotlib.pyplot as plt
import numpy as np
from scipy.stats import kendalltau, spearmanr


ROOT_DIR = Path(__file__).resolve().parents[1]
EXPORT_DIR = ROOT_DIR / "storage" / "app" / "exports" / "evaluacion_ia"
CHARTS_DIR = EXPORT_DIR / "graficos"

ENFOQUES = ["baseline_keywords", "semantic_embeddings", "hybrid_llm"]
ENFOQUE_LABELS = {
    "baseline_keywords": "Línea Base\n(Palabras Clave)",
    "semantic_embeddings": "Embeddings\n(Gemini)",
    "hybrid_llm": "Híbrido + LLM\n(Gemini Flash Lite)",
}
ENFOQUE_SHORT = {
    "baseline_keywords": "Línea Base",
    "semantic_embeddings": "Embeddings",
    "hybrid_llm": "Híbrido + LLM",
}
ENFOQUE_COLORS = {
    "baseline_keywords": "#64748B",
    "semantic_embeddings": "#1D4ED8",
    "hybrid_llm": "#B71C1C",
}

ESCENARIOS_ORDEN = [
    "match_ideal",
    "sinonimo_semantico",
    "keyword_stuffing",
    "faltante_obligatorio",
    "perfil_no_afin",
]
ESCENARIO_LABELS = {
    "match_ideal": "Match ideal\n(rel=3)",
    "sinonimo_semantico": "Sinónimo semántico\n(rel=2-3)",
    "keyword_stuffing": "Keyword stuffing\n(rel=1)",
    "faltante_obligatorio": "Faltante obligatorio\n(rel=0)",
    "perfil_no_afin": "Perfil no afín\n(rel=0)",
}

UMBRAL_RELEVANCIA = 2
UMBRAL_MATCHING = 60.0


def read_csv_rows(path: Path) -> list[dict[str, str]]:
    if not path.exists():
        raise FileNotFoundError(f"No se encontro el archivo requerido: {path}")
    with path.open("r", encoding="utf-8-sig", newline="") as handle:
        return list(csv.DictReader(handle))


def write_csv_rows(path: Path, fieldnames: list[str], rows: list[dict[str, Any]]) -> None:
    path.parent.mkdir(parents=True, exist_ok=True)
    with path.open("w", encoding="utf-8-sig", newline="") as handle:
        writer = csv.DictWriter(handle, fieldnames=fieldnames)
        writer.writeheader()
        for row in rows:
            writer.writerow(row)


def safe_float(val: Any) -> float:
    return float(val) if val not in (None, "") else 0.0


def compute_rank_correlations(detalle: list[dict[str, str]]) -> list[dict[str, Any]]:
    by_enfoque_offer: dict[str, dict[str, list[dict[str, str]]]] = defaultdict(lambda: defaultdict(list))
    offer_names: dict[str, str] = {}

    for row in detalle:
        enf = row["enfoque"]
        oid = row["id_oferta_laboral"]
        offer_names[oid] = row["oferta"]
        by_enfoque_offer[enf][oid].append(row)

    results: list[dict[str, Any]] = []

    for enf in ENFOQUES:
        offer_rhos: list[float] = []
        offer_taus: list[float] = []
        all_scores: list[float] = []
        all_rels: list[int] = []

        offer_rows_out: list[dict[str, Any]] = []
        for oid in sorted(by_enfoque_offer[enf].keys(), key=int):
            rows = by_enfoque_offer[enf][oid]
            scores = [safe_float(r["puntaje_obtenido"]) for r in rows]
            rels = [int(r["relevancia_esperada"]) for r in rows]
            all_scores.extend(scores)
            all_rels.extend(rels)

            sp = spearmanr(scores, rels)
            kt = kendalltau(scores, rels)
            rho = 0.0 if np.isnan(sp.statistic) else float(sp.statistic)
            rho_p = 1.0 if np.isnan(sp.pvalue) else float(sp.pvalue)
            tau = 0.0 if np.isnan(kt.statistic) else float(kt.statistic)
            tau_p = 1.0 if np.isnan(kt.pvalue) else float(kt.pvalue)

            offer_rhos.append(rho)
            offer_taus.append(tau)
            offer_rows_out.append({
                "ambito": "oferta",
                "id_oferta_laboral": int(oid),
                "oferta": offer_names[oid],
                "enfoque": enf,
                "n_casos": len(rows),
                "spearman_rho": round(rho, 4),
                "spearman_p_value": round(rho_p, 6),
                "kendall_tau": round(tau, 4),
                "kendall_p_value": round(tau_p, 6),
            })

        # calcula macro promedio por oferta y correlacion global agrupada sobre los 24 casos
        sp_all = spearmanr(all_scores, all_rels)
        kt_all = kendalltau(all_scores, all_rels)
        results.append({
            "ambito": "global_macro",
            "id_oferta_laboral": "",
            "oferta": "GLOBAL (Promedio por oferta)",
            "enfoque": enf,
            "n_casos": len(all_scores),
            "spearman_rho": round(float(np.mean(offer_rhos)), 4),
            "spearman_p_value": "",
            "kendall_tau": round(float(np.mean(offer_taus)), 4),
            "kendall_p_value": "",
        })
        results.append({
            "ambito": "global_pooled",
            "id_oferta_laboral": "",
            "oferta": "GLOBAL (24 casos agrupados)",
            "enfoque": enf,
            "n_casos": len(all_scores),
            "spearman_rho": round(0.0 if np.isnan(sp_all.statistic) else float(sp_all.statistic), 4),
            "spearman_p_value": round(1.0 if np.isnan(sp_all.pvalue) else float(sp_all.pvalue), 6),
            "kendall_tau": round(0.0 if np.isnan(kt_all.statistic) else float(kt_all.statistic), 4),
            "kendall_p_value": round(1.0 if np.isnan(kt_all.pvalue) else float(kt_all.pvalue), 6),
        })
        results.extend(offer_rows_out)

    return results


def compute_scenario_analysis(detalle: list[dict[str, str]]) -> list[dict[str, Any]]:
    grouped: dict[tuple[str, str], list[dict[str, str]]] = defaultdict(list)
    for row in detalle:
        grouped[(row["escenario"], row["enfoque"])].append(row)

    out: list[dict[str, Any]] = []
    for esc in ESCENARIOS_ORDEN:
        for enf in ENFOQUES:
            rows = grouped.get((esc, enf), [])
            if not rows:
                continue
            scores = [safe_float(r["puntaje_obtenido"]) for r in rows]
            rels = [int(r["relevancia_esperada"]) for r in rows]
            aciertos = 0
            fallbacks = 0
            for r in rows:
                actual_pos = int(r["relevancia_esperada"]) >= UMBRAL_RELEVANCIA
                pred_pos = safe_float(r["puntaje_obtenido"]) >= UMBRAL_MATCHING
                if actual_pos == pred_pos:
                    aciertos += 1
                if r["estado"] == "fallback":
                    fallbacks += 1

            out.append({
                "escenario": esc,
                "enfoque": enf,
                "n_casos": len(rows),
                "relevancia_media": round(float(np.mean(rels)), 2),
                "puntaje_promedio": round(float(np.mean(scores)), 2),
                "desviacion_std": round(float(np.std(scores, ddof=1)) if len(scores) > 1 else 0.0, 2),
                "puntaje_min": round(float(np.min(scores)), 2),
                "puntaje_max": round(float(np.max(scores)), 2),
                "aciertos_binarios": aciertos,
                "tasa_acierto_pct": round((aciertos / len(rows)) * 100.0, 1),
                "fallbacks": fallbacks,
            })

    return out


def setup_matplotlib_style() -> None:
    plt.rcParams.update({
        "font.family": "DejaVu Sans",
        "font.size": 10,
        "axes.titlesize": 12.5,
        "axes.titleweight": "bold",
        "axes.labelsize": 10.5,
        "axes.edgecolor": "#CBD5E1",
        "axes.linewidth": 0.9,
        "grid.color": "#E2E8F0",
        "grid.linestyle": "--",
        "grid.linewidth": 0.7,
        "figure.facecolor": "white",
        "axes.facecolor": "white",
    })


def plot_fig01_global_metrics(resumen: list[dict[str, str]]) -> Path:
    globales = {r["enfoque"]: r for r in resumen if r["ambito"] == "global"}
    metrics = [
        ("precision_at_3", "P@3"),
        ("precision_at_5", "P@5"),
        ("recall_at_5", "Recall@5"),
        ("ndcg_at_5", "NDCG@5"),
        ("mrr", "MRR"),
        ("accuracy_binaria", "Accuracy"),
        ("f1_score", "F1-Score"),
    ]

    x = np.arange(len(metrics))
    width = 0.25

    fig, ax = plt.subplots(figsize=(11, 5.4))
    for i, enf in enumerate(ENFOQUES):
        vals = [safe_float(globales[enf][key]) for key, _ in metrics]
        bars = ax.bar(
            x + (i - 1) * width,
            vals,
            width,
            label=ENFOQUE_SHORT[enf],
            color=ENFOQUE_COLORS[enf],
            edgecolor="white",
            linewidth=0.7,
            zorder=3,
        )
        for bar, v in zip(bars, vals):
            ax.text(
                bar.get_x() + bar.get_width() / 2.0,
                v + 0.014,
                f"{v:.2f}",
                ha="center",
                va="bottom",
                fontsize=8,
                fontweight="bold",
                color="#1E293B",
            )

    ax.set_title("Comparativa Global de Métricas de Ranking y Clasificación (EVAL-IA-01, n = 24)", pad=14)
    ax.set_ylabel("Valor de métrica (escala 0.0 – 1.0)")
    ax.set_xticks(x)
    ax.set_xticklabels([label for _, label in metrics], fontweight="bold")
    ax.set_ylim(0, 1.14)
    ax.yaxis.grid(True, zorder=0)
    ax.spines["top"].set_visible(False)
    ax.spines["right"].set_visible(False)
    ax.legend(frameon=True, facecolor="#F8FAFC", edgecolor="#CBD5E1", loc="upper right", ncol=3)

    out_path = CHARTS_DIR / "fig01_comparativa_metricas_globales.png"
    fig.savefig(out_path, dpi=300, bbox_inches="tight")
    plt.close(fig)
    return out_path


def plot_fig02_f1_by_offer(resumen: list[dict[str, str]]) -> Path:
    ofertas_orden = []
    seen = set()
    for r in resumen:
        if r["ambito"] == "oferta" and r["oferta"] not in seen:
            ofertas_orden.append(r["oferta"])
            seen.add(r["oferta"])

    short_offer_names = {
        "Desarrollador Full Stack PHP / Laravel": "Full Stack\nPHP / Laravel",
        "Analista de Datos Python / SQL": "Analista de Datos\nPython / SQL",
        "Diseñador UX/UI Senior Figma": "Diseñador UX/UI\nSenior Figma",
    }

    grupos = ofertas_orden + ["GLOBAL (Todas las ofertas)"]
    etiquetas = [short_offer_names.get(o, o) for o in ofertas_orden] + ["GLOBAL\n(24 casos)"]

    lookup = {(r["oferta"], r["enfoque"]): safe_float(r["f1_score"]) for r in resumen}

    x = np.arange(len(grupos))
    width = 0.25

    fig, ax = plt.subplots(figsize=(10, 5.2))
    for i, enf in enumerate(ENFOQUES):
        vals = [lookup[(g, enf)] for g in grupos]
        bars = ax.bar(
            x + (i - 1) * width,
            vals,
            width,
            label=ENFOQUE_SHORT[enf],
            color=ENFOQUE_COLORS[enf],
            edgecolor="white",
            linewidth=0.7,
            zorder=3,
        )
        for bar, v in zip(bars, vals):
            ax.text(
                bar.get_x() + bar.get_width() / 2.0,
                v + 0.015,
                f"{v:.3f}",
                ha="center",
                va="bottom",
                fontsize=8.5,
                fontweight="bold",
                color="#1E293B",
            )

    ax.set_title("F1-Score por Convocatoria Experimental y Resumen Global", pad=14)
    ax.set_ylabel("F1-Score (corte relevancia ≥ 2, umbral 60%)")
    ax.set_xticks(x)
    ax.set_xticklabels(etiquetas, fontweight="bold")
    ax.set_ylim(0, 1.15)
    ax.yaxis.grid(True, zorder=0)
    ax.spines["top"].set_visible(False)
    ax.spines["right"].set_visible(False)
    ax.legend(frameon=True, facecolor="#F8FAFC", edgecolor="#CBD5E1", loc="upper left", ncol=3)

    out_path = CHARTS_DIR / "fig02_f1_por_oferta.png"
    fig.savefig(out_path, dpi=300, bbox_inches="tight")
    plt.close(fig)
    return out_path


def plot_fig03_quality_latency_tradeoff(resumen: list[dict[str, str]]) -> Path:
    globales = {r["enfoque"]: r for r in resumen if r["ambito"] == "global"}

    fig, ax = plt.subplots(figsize=(9.5, 5.2))

    lat_vals = [safe_float(globales[e]["latencia_media_ms"]) for e in ENFOQUES]
    f1_vals = [safe_float(globales[e]["f1_score"]) for e in ENFOQUES]
    ndcg_vals = [safe_float(globales[e]["ndcg_at_5"]) for e in ENFOQUES]
    cost_vals = [safe_float(globales[e]["costo_total_usd"]) for e in ENFOQUES]
    tok_vals = [int(float(globales[e]["tokens_totales"])) for e in ENFOQUES]

    posiciones = {
        "baseline_keywords": (140, 0.855, "left"),
        "semantic_embeddings": (1633, 0.752, "center"),
        "hybrid_llm": (3560, 0.908, "right"),
    }

    for i, enf in enumerate(ENFOQUES):
        size = 180 + (tok_vals[i] / 120.0)
        ax.scatter(
            lat_vals[i],
            f1_vals[i],
            s=size,
            color=ENFOQUE_COLORS[enf],
            alpha=0.9,
            edgecolors="#0F172A",
            linewidth=1.2,
            zorder=4,
            label=ENFOQUE_SHORT[enf],
        )
        tx, ty, ha = posiciones[enf]
        anotacion = (
            f"{ENFOQUE_SHORT[enf]}\n"
            f"F1={f1_vals[i]:.3f} | NDCG@5={ndcg_vals[i]:.4f}\n"
            f"Lat={lat_vals[i]:.1f} ms | Costo=${cost_vals[i]:.4f}"
        )
        ax.annotate(
            anotacion,
            xy=(lat_vals[i], f1_vals[i]),
            xytext=(tx, ty),
            ha=ha,
            fontsize=8.5,
            fontweight="bold",
            color="#1E293B",
            arrowprops=dict(arrowstyle="-", color=ENFOQUE_COLORS[enf], lw=1.0, shrinkA=4, shrinkB=9),
            bbox=dict(boxstyle="round,pad=0.35", facecolor="#F8FAFC", edgecolor=ENFOQUE_COLORS[enf], alpha=0.96),
            zorder=5,
        )

    ax.plot(lat_vals, f1_vals, linestyle=":", color="#94A3B8", linewidth=1.2, zorder=2)
    ax.set_title("Compromiso Calidad (F1-Score) vs Latencia Media y Costo Operativo", pad=14)
    ax.set_xlabel("Latencia media por evaluación (ms)")
    ax.set_ylabel("F1-Score global (escala 0.0 – 1.0)")
    ax.set_xlim(-250, max(lat_vals) + 650)
    ax.set_ylim(0.72, 0.96)
    ax.grid(True, zorder=0)
    ax.spines["top"].set_visible(False)
    ax.spines["right"].set_visible(False)

    out_path = CHARTS_DIR / "fig03_tradeoff_calidad_latencia.png"
    fig.savefig(out_path, dpi=300, bbox_inches="tight")
    plt.close(fig)
    return out_path


def plot_fig04_score_by_scenario(escenarios: list[dict[str, Any]]) -> Path:
    lookup = {(r["escenario"], r["enfoque"]): (r["puntaje_promedio"], r["desviacion_std"]) for r in escenarios}

    x = np.arange(len(ESCENARIOS_ORDEN))
    width = 0.25

    fig, ax = plt.subplots(figsize=(11.2, 5.5))
    for i, enf in enumerate(ENFOQUES):
        means = [lookup[(esc, enf)][0] for esc in ESCENARIOS_ORDEN]
        bars = ax.bar(
            x + (i - 1) * width,
            means,
            width,
            label=ENFOQUE_SHORT[enf],
            color=ENFOQUE_COLORS[enf],
            edgecolor="white",
            linewidth=0.7,
            zorder=3,
        )
        for bar, m in zip(bars, means):
            ax.text(
                bar.get_x() + bar.get_width() / 2.0,
                m + 1.8,
                f"{m:.1f}",
                ha="center",
                va="bottom",
                fontsize=8,
                fontweight="bold",
                color="#1E293B",
                bbox=dict(facecolor="white", edgecolor="none", pad=0.6, alpha=0.88),
                zorder=5,
            )

    ax.axhline(
        UMBRAL_MATCHING,
        color="#D97706",
        linestyle="--",
        linewidth=1.5,
        label=f"Umbral binario ({UMBRAL_MATCHING:.0f}%)",
        zorder=4,
    )
    ax.set_title("Puntaje Promedio por Escenario de Evaluación (Batería de 24 CVs PDF)", pad=14)
    ax.set_ylabel("Puntaje de matching obtenido (0 – 100)")
    ax.set_xticks(x)
    ax.set_xticklabels([ESCENARIO_LABELS[e] for e in ESCENARIOS_ORDEN], fontweight="bold")
    ax.set_ylim(0, 108)
    ax.yaxis.grid(True, zorder=0)
    ax.spines["top"].set_visible(False)
    ax.spines["right"].set_visible(False)
    ax.legend(frameon=True, facecolor="#F8FAFC", edgecolor="#CBD5E1", loc="upper right", ncol=2)

    out_path = CHARTS_DIR / "fig04_puntaje_por_escenario.png"
    fig.savefig(out_path, dpi=300, bbox_inches="tight")
    plt.close(fig)
    return out_path


def main() -> None:
    CHARTS_DIR.mkdir(parents=True, exist_ok=True)
    setup_matplotlib_style()

    detalle = read_csv_rows(EXPORT_DIR / "ejecuciones_detalle.csv")
    resumen = read_csv_rows(EXPORT_DIR / "resumen_metricas.csv")
    rubrica = read_csv_rows(EXPORT_DIR / "rubrica_dataset.csv")

    concordancia = compute_rank_correlations(detalle)
    escenarios = compute_scenario_analysis(detalle)

    write_csv_rows(
        EXPORT_DIR / "concordancia_ranking.csv",
        ["ambito", "id_oferta_laboral", "oferta", "enfoque", "n_casos", "spearman_rho", "spearman_p_value", "kendall_tau", "kendall_p_value"],
        concordancia,
    )
    write_csv_rows(
        EXPORT_DIR / "analisis_por_escenario.csv",
        ["escenario", "enfoque", "n_casos", "relevancia_media", "puntaje_promedio", "desviacion_std", "puntaje_min", "puntaje_max", "aciertos_binarios", "tasa_acierto_pct", "fallbacks"],
        escenarios,
    )

    charts = [
        plot_fig01_global_metrics(resumen),
        plot_fig02_f1_by_offer(resumen),
        plot_fig03_quality_latency_tradeoff(resumen),
        plot_fig04_score_by_scenario(escenarios),
    ]

    analisis_json = {
        "experimento": "EVAL-IA-01",
        "total_casos_rubrica": len(rubrica),
        "total_ejecuciones": len(detalle),
        "umbral_relevancia": UMBRAL_RELEVANCIA,
        "umbral_matching": UMBRAL_MATCHING,
        "metricas_globales": [r for r in resumen if r["ambito"] == "global"],
        "concordancia_ranking": concordancia,
        "analisis_por_escenario": escenarios,
        "graficos_generados": [p.name for p in charts],
    }

    json_path = EXPORT_DIR / "analisis_estadistico_articulo.json"
    json_path.write_text(json.dumps(analisis_json, indent=2, ensure_ascii=False), encoding="utf-8")

    print(f"ANALISIS_OK casos={len(rubrica)} ejecuciones={len(detalle)} graficos={len(charts)}")
    for c in charts:
        print(f"  PNG: {c.name} ({c.stat().st_size} bytes)")


if __name__ == "__main__":
    main()
