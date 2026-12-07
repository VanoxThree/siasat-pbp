import { useEffect, useState } from "react";

/** [Admin] Muat data sekali saat dipasang. */
function useFetch(request) {
  const [state, setState] = useState({ data: null, error: "" });

  useEffect(() => {
    let ignore = false;

    request()
      .then((data) => {
        if (!ignore) {
          setState({ data, error: "" });
        }
      })
      .catch((error) => {
        if (!ignore) {
          setState({ data: null, error: error.message });
        }
      });

    return () => {
      ignore = true;
    };
  }, [request]);

  return state;
}

export default useFetch;
