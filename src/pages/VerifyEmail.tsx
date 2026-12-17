import { useSearchParams, Link } from "react-router-dom";
import { useVerifySubscriber } from "@/integrations/wordpress/client";
import { Layout } from "@/components/layout/Layout";
import { Button } from "@/components/ui/button";

export default function VerifyEmail() {
  const [params] = useSearchParams();
  const stop = params.has("cancel");
  const token = params.get(stop ? "cancel" : "token") ?? "";
  const valid = /^[0-9a-f]{64}$/.test(token);
  const action = useVerifySubscriber(stop);
  const title = stop ? "Διακοπή ενημερώσεων" : "Επιβεβαίωση εγγραφής";
  return (
    <Layout>
      <section className="mx-auto max-w-lg px-5 py-24 text-center text-primary">
        <h1 className="mb-6 text-3xl font-semibold">{title}</h1>
        <div role="status" className="mb-6">
          {!valid ? "Ανοίξτε τον πλήρη σύνδεσμο από το email σας." :
            action.isSuccess ? (stop ? "Η συνδρομή σας διακόπηκε." : "Η εγγραφή σας επιβεβαιώθηκε.") :
            action.error?.message || (stop ? "Θέλετε να σταματήσετε να λαμβάνετε email από τη ΔΕΥΑΑ;" : "Επιβεβαιώστε ότι θέλετε να λαμβάνετε email από τη ΔΕΥΑΑ.")}
        </div>
        {valid && !action.isSuccess && (
          <Button disabled={action.isPending} onClick={() => action.mutate(token)}>
            {action.isPending ? "Παρακαλώ περιμένετε…" : title}
          </Button>
        )}
        <Link className="mt-8 block underline" to="/">Επιστροφή στην αρχική</Link>
      </section>
    </Layout>
  );
}
