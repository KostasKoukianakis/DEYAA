import { useState } from "react";
import { useSubscribe } from "@/integrations/wordpress/client";
import { NotARobotCheckbox } from "./NotARobotCheckbox";

export function Newsletter() {
  const [stop, setStop] = useState(false);
  const signup = useSubscribe(stop);
  const [token, setToken] = useState<string | null>(null);
  const [attempt, setAttempt] = useState(0);
  return (
    <details className="mt-5 max-w-sm">
      <summary className="cursor-pointer underline underline-offset-4">Ενημερώσεις με email</summary>
      {signup.isSuccess ? <p role="status">Αν απαιτείται επιβεβαίωση, θα λάβετε σύνδεσμο στο email σας.</p> : (
        <form className="mt-3 grid gap-3 text-sm" onSubmit={(event) => {
          event.preventDefault();
          const email = String(new FormData(event.currentTarget).get("email"));
          signup.mutate({email, captchaToken:token, consent:"yes"}, {
            onError: () => { setToken(null); setAttempt(value => value + 1); }
          });
        }}>
          <input className="rounded border bg-white p-2 text-primary" type="email" name="email" aria-label="Email" placeholder="Email" required />
          {!stop && <label><input type="checkbox" required /> Επιθυμώ να λαμβάνω ενημερώσεις της ΔΕΥΑΑ.</label>}
          <NotARobotCheckbox onVerify={setToken} resetKey={attempt} />
          <button disabled={!token || signup.isPending} className="rounded-full border px-3 py-2 disabled:opacity-60">{stop ? "Αποστολή συνδέσμου διαγραφής" : "Εγγραφή"}</button>
          <button type="button" className="underline" disabled={signup.isPending} onClick={() => {
            signup.reset();
            setStop(!stop);
            setToken(null);
            setAttempt(value => value + 1);
          }}>{stop ? "Επιστροφή στην εγγραφή" : "Διακοπή ενημερώσεων"}</button>
          {signup.error && <p role="alert">{signup.error.message}</p>}
        </form>
      )}
    </details>
  );
}
