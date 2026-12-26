# 0007: No PIN inside the seller app

Status: accepted, 2026-12-26. Replaces the PIN in the plan (sections 1.1 and 2) and in the kickoff.

**Decision.** The seller logs in once with phone and password while online, and stays logged in offline until he logs out. There is no app PIN; the phone's own screen lock protects it.

**Consequences.**
- Whoever holds an unlocked phone can open the app and sell from it. The admin's remedy for a lost phone is to revoke the device, which stops its syncing; what is already stored on the phone stays readable there.
- Logging out and changing the seller on a phone need internet, because only the server can check a password.
- Logging out deletes nothing. Sales not sent yet wait on the phone, and another seller cannot log in on it until their owner has sent them.
