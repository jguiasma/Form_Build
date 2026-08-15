import pandas as pd
import matplotlib.pyplot as plt

df = pd.read_csv("github_models_evaluation.csv")

df["score"] = pd.to_numeric(df["score"], errors="coerce")
df["latency_seconds"] = pd.to_numeric(df["latency_seconds"], errors="coerce")
df["total_tokens"] = pd.to_numeric(df["total_tokens"], errors="coerce")

summary = df.groupby("model").agg(
    average_score=("score", "mean"),
    average_latency=("latency_seconds", "mean"),
    average_tokens=("total_tokens", "mean"),
    valid_json_rate=("json_valid", lambda x: (x.astype(str) == "True").mean() * 100),
).reset_index()

summary["average_score"].plot(kind="bar", color="#1148ad")
plt.xticks(range(len(summary["model"])), summary["model"], rotation=35, ha="right")
plt.ylabel("Average Score")
plt.title("Average Score by Model")
plt.tight_layout()
plt.savefig("average_score_by_model.png")
plt.close()

summary["average_latency"].plot(kind="bar", color="#0f766e")
plt.xticks(range(len(summary["model"])), summary["model"], rotation=35, ha="right")
plt.ylabel("Latency (seconds)")
plt.title("Average Latency by Model")
plt.tight_layout()
plt.savefig("average_latency_by_model.png")
plt.close()

summary["average_tokens"].plot(kind="bar", color="#ea580c")
plt.xticks(range(len(summary["model"])), summary["model"], rotation=35, ha="right")
plt.ylabel("Average Tokens")
plt.title("Average Token Usage by Model")
plt.tight_layout()
plt.savefig("average_tokens_by_model.png")
plt.close()

summary["valid_json_rate"].plot(kind="bar", color="#16a34a")
plt.xticks(range(len(summary["model"])), summary["model"], rotation=35, ha="right")
plt.ylabel("Valid JSON Rate (%)")
plt.title("Valid JSON Rate by Model")
plt.tight_layout()
plt.savefig("valid_json_rate_by_model.png")
plt.close()

print("Charts generated:")
print("- average_score_by_model.png")
print("- average_latency_by_model.png")
print("- average_tokens_by_model.png")
print("- valid_json_rate_by_model.png")