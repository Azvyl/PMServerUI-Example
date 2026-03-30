<?php
declare(strict_types=1);

namespace Azvyl\UIExample;

use Azvyl\PMServerUI\PMServerUI;
use Azvyl\PMServerUI\ui\ActionFormData;
use Azvyl\PMServerUI\ui\ActionFormResponse;
use Azvyl\PMServerUI\ui\FormCancelationReason;
use Azvyl\PMServerUI\ui\MessageFormData;
use Azvyl\PMServerUI\ui\MessageFormResponse;
use Azvyl\PMServerUI\ui\ModalFormData;
use Azvyl\PMServerUI\ui\ModalFormResponse;
use Azvyl\PMServerUI\UIRawMessage;
use Azvyl\PMServerUI\ddui\CustomForm;
use Azvyl\PMServerUI\ddui\Observable;
use Azvyl\PMServerUI\ddui\DropdownItem;
use pocketmine\command\Command;
use pocketmine\command\CommandSender;
use pocketmine\event\Listener;
use pocketmine\event\player\PlayerChatEvent;
use pocketmine\player\Player;
use pocketmine\plugin\PluginBase;
use pocketmine\scheduler\ClosureTask;

class UIExample extends PluginBase implements Listener{

	protected function onEnable() : void{
		PMServerUI::register($this);
		$this->getServer()->getPluginManager()->registerEvents($this, $this);
	}

	public function onCommand(CommandSender $sender, Command $command, string $label, array $args) : bool{
		if(!$sender instanceof Player){
			return true;
		}
		if($command->getName() == "ui"){
			$this->showForm($sender, $args[0] ?? "");
		}elseif($command->getName() == "ddui"){
			$this->showDDUI($sender, $args[0] ?? "");
		}
		return true;
	}

	private function showForm(Player $player, string $type) : void{
		switch($type){
			case "0":
			case "showActionForm":
				$this->showActionForm($player);
				break;
			case "1":
			case "showBasicMessageForm":
				$this->showBasicMessageForm($player);
				break;
			case "2":
			case "showTranslatedMessageForm":
				$this->showTranslatedMessageForm($player);
				break;
			case "3":
			case "showBasicModalForm":
				$this->showBasicModalForm($player);
				break;
			default:
				ActionFormData::create()
					->title("Form Example")
					->body("Select example:")
					->button("showActionForm")
					->button("showBasicMessageForm")
					->button("showTranslatedMessageForm")
					->button("showBasicModalForm")

					->show($player)->then(function(ActionFormResponse $response) use ($player) : void{
						if($response->canceled || $response->selection === null){
							return;
						}
						$this->showForm($player, (string) $response->selection);
					});
		}
	}

	/**
	 * Shows a very basic action form.
	 */
	public function showActionForm(Player $player) : void{
		$form = ActionFormData::create()
			->title("Test Title")
			->body("Body text here!")
			->button("Button 1")
			->header("Header")
			->divider()
			->button("Button with local image", "textures/ui/icon_bell")
			->label("Label")
			->divider()
			->button("Another button", "https://github.com/Mojang/bedrock-samples/blob/main/resource_pack/textures/ui/Add-Ons_Nav_Icon36x36.png?raw=true", "url");

		$form->show($player)
			->then(function(ActionFormResponse $result) use ($player) : void{
				if($result->canceled){
					$player->sendMessage("Player exited out of the dialog. Note that if the chat window is up, dialogs are automatically canceled.");
				}else{
					$player->sendMessage("Your result was: " . $result->selection);
				}
			})
			->catch(function(\Throwable $t) : void{
				$this->getLogger()->notice("Hey!! {$t->getMessage()}");
			});
	}

	/**
	 * Shows an example two-button dialog.
	 */
	public function showBasicMessageForm(Player $player) : void{
		$messageForm = MessageFormData::create()
			->title("Message Form Example")
			->body("This shows a simple example using §o§7MessageFormData§r.")
			->button1("Button 1")
			->button2("Button 2");

		$messageForm->show($player)
			->then(function(MessageFormResponse $formData) use ($player) : void{
				// player canceled the form, or another dialog was up and open.
				if($formData->canceled || $formData->selection === null){
					return;
				}

				$player->sendMessage("You selected " . ($formData->selection === 0 ? "Button 1" : "Button 2"));
			})
			->catch(function(\Throwable $t) : void{
				$this->getLogger()->notice("Failed to show form: " . $t->getMessage());
			});
	}

	/**
	 * Shows an example translated two-button dialog.
	 */
	public function showTranslatedMessageForm(Player $player) : void{
		$messageForm = MessageFormData::create()
			->title(new UIRawMessage(translate: "permissions.removeplayer"))
			->body(new UIRawMessage(translate: "accessibility.list.or.two", with: ["Player 1", "Player 2"]))
			->button1("Player 1")
			->button2("Player 2");

		$messageForm->show($player)
			->then(function(MessageFormResponse $formData) use ($player) : void{
				// player canceled the form, or another dialog was up and open.
				if($formData->canceled || $formData->selection === null){
					return;
				}

				$player->sendMessage("You selected " . ($formData->selection === 0 ? "Player 1" : "Player 2"));
			})
			->catch(function(\Throwable $t) : void{
				$this->getLogger()->notice("Failed to show form: " . $t->getMessage());
			});
	}

	/**
	 * Shows an example multiple-control modal dialog.
	 */
	public function showBasicModalForm(Player $player) : void{
		$modalForm = ModalFormData::create()->title("Example Modal Controls for §o§7ModalFormData§r");

		$modalForm->toggle("Toggle");
		$modalForm->toggle("Toggle, default", default: true);
		$modalForm->toggle("Toggle, default, tooltip", default: true, tooltip: "Hovered");

		$modalForm->header("Header");
		$modalForm->divider();

		$modalForm->slider("Slider", 0, 50);
		$modalForm->slider("Slider, custom step", 0, 50, step: 5);
		$modalForm->slider("Slider, default, custom step", 0, 50, default: 30, step: 5);
		$modalForm->slider("Slider, default, tooltip, custom step", 0, 50, default: 30, tooltip: "Hi", step: 5);

		$modalForm->label("hi!!");
		$modalForm->divider();

		$modalForm->dropdown("Dropdown", ["option 1", "option 2", "option 3"]);
		$modalForm->dropdown("Dropdown, tooltip", ["option 1", "option 2", "option 3"], tooltip: "Cool");
		$modalForm->dropdown("Dropdown, default", ["option 1", "option 2", "option 3"], defaultIndex: 2);

		$modalForm->divider();

		$modalForm->textField("Input");
		$modalForm->textField("Input", "type text here");
		$modalForm->textField("Input, default", "type text here", default: "this is default");
		$modalForm->textField("Input, default, tooltip", "type text here", default: "this is default", tooltip: "Lorem ipsum dolor sit amet, consectetur adipisicing elit, sed do eiusmod tempor incididunt ut labore et dolore magna aliqua.");

		$modalForm->submitButton("Send ^-^");

		$modalForm->show($player)
			->then(function(ModalFormResponse $formData) use ($player) : void{
				$player->sendMessage("Modal form results: " . json_encode($formData->formValues, JSON_UNESCAPED_SLASHES, 2));
			})
			->catch(function(\Throwable $t) : void{
				$this->getLogger()->notice("Failed to show form: {$t->getMessage()}");
			});
	}

	/**
	 * Sends the form to the player and try again if the player still has the chat open.
	 */
	public function deferShowForm(Player $player, int $attempt = 0) : void{
		ActionFormData::create()
			->body("Yeyy!! Happy to see you now")

			->show($player)->then(function(ActionFormResponse $response) use ($player, $attempt) : void{
				if($response->canceled && $response->cancelationReason === FormCancelationReason::UserBusy){
					if($attempt >= 8){
						$player->sendMessage("Ugh... we already tried to send you form 8 times");
						return;
					}
					$player->sendMessage("Hey!! Please close your chat ui, we want to send you a form! (attempt $attempt)");
					$this->getScheduler()->scheduleDelayedTask(new ClosureTask(function() use ($attempt, $player) : void{
						if($player->isConnected()){
							$this->deferShowForm($player, $attempt + 1);
						}
					}), 20);
				}
			});
	}

	public function showDDUI(Player $player, string $type) : void{
		switch((int) $type){
			case 1:
				CustomForm::create($player, "Case 1 - Title string")
					->label("Minimal CustomForm with string title")
					->show()
					->then(function(bool $wasShown) : void{
						$this->getLogger()->info("[DDUI] case 1 shown: " . ($wasShown ? "true" : "false"));
					})
					->catch(function(\Throwable $e) : void{
						$this->getLogger()->error("[DDUI] case 1 error: {$e->getMessage()}");
					});
				break;
			case 2:
				$nestedTitle = new UIRawMessage(rawtext: [
					new UIRawMessage(text: "Case 2 - "),
					new UIRawMessage(
						translate: "accessibility.list.or.two",
						with: new UIRawMessage(rawtext: [
							new UIRawMessage(text: "UIRawMessage"),
							new UIRawMessage(translate: "accessibility.button.tts.title")
						])
					)
				]);

				CustomForm::create($player, $nestedTitle)
					->header("Nested raw title active")
					->label(new UIRawMessage(rawtext: [new UIRawMessage(text: "Title rendered using nested rawtext + translate + with")]))
					->show()
					->then(function(bool $wasShown) : void{
						$this->getLogger()->info("[DDUI] case 2 shown: " . ($wasShown ? "true" : "false"));
					})
					->catch(function(\Throwable $e) : void{
						$this->getLogger()->error("[DDUI] case 2 error: {$e->getMessage()}");
					});
				break;
			case 3:
				$playerName = Observable::create($player->getName(), true);
				$mode = Observable::create(1, true);
				$hardcore = Observable::create(false, true);
				$volume = Observable::create(60, true);
				$summary = Observable::create("Summary not updated yet", false);

				$refreshSummary = function() use ($playerName, $mode, $hardcore, $volume, $summary) : void{
					$summary->setData(
						"Name={$playerName->getData()} | Mode={$mode->getData()} | Hardcore=" .
						(($hardcore->getData() === true) ? "true" : "false") .
						" | Volume={$volume->getData()}"
					);
				};

				$playerName->subscribe(function() use ($refreshSummary) : void{ $refreshSummary(); });
				$mode->subscribe(function() use ($refreshSummary) : void{ $refreshSummary(); });
				$hardcore->subscribe(function() use ($refreshSummary) : void{ $refreshSummary(); });
				$volume->subscribe(function() use ($refreshSummary) : void{ $refreshSummary(); });
				$refreshSummary();

				CustomForm::create($player, "Case 3 - Combined form")
					->closeButton()
					->header("Profile Settings")
					->label($summary)
					->divider()
					->textField("Name", $playerName, "Observable<string> clientWritable")
					->dropdown("Mode", $mode, [
						new DropdownItem("Casual", 0),
						new DropdownItem("Normal", 1),
						new DropdownItem("Expert", 2),
					], "Observable<number> from dropdown")
					->toggle("Hardcore", $hardcore, "Observable<boolean> from toggle")
					->slider("Volume", $volume, 0, 100, "Observable<number> from slider", null, 5)
					->spacer()
					->button("Log getData()", function() use ($playerName, $mode, $hardcore, $volume) : void{
						$this->getLogger()->info("[DDUI] case 3 values => name={$playerName->getData()}, mode={$mode->getData()}, hardcore=" . (($hardcore->getData() === true) ? "true" : "false") . ", volume={$volume->getData()}");
					})
					->show()
					->then(function(bool $wasShown) : void{
						$this->getLogger()->info("[DDUI] case 3 shown: " . ($wasShown ? "true" : "false"));
					})
					->catch(function(\Throwable $e) : void{
						$this->getLogger()->error("[DDUI] case 3 error: {$e->getMessage()}");
					});
				break;
			case 4:
				$titleObs = Observable::create("Case 4 - Dynamic visibility", false);
				$buttonDisabled = Observable::create(false, false);
				$advancedVisible = Observable::create(true, false);
				$dividerVisible = Observable::create(true, false);
				$notes = Observable::create("Click a button to change state", false);
				$notesField = Observable::create("Initial note", true);

				$updateNotes = function() use ($buttonDisabled, $advancedVisible, $dividerVisible, $notesField, $notes) : void{
					$notes->setData(
						"disabled=" . (($buttonDisabled->getData() === true) ? "true" : "false") .
						" | advancedVisible=" . (($advancedVisible->getData() === true) ? "true" : "false") .
						" | dividerVisible=" . (($dividerVisible->getData() === true) ? "true" : "false") .
						" | note={$notesField->getData()}"
					);
				};

				$notesField->subscribe(function() use ($updateNotes) : void{ $updateNotes(); });
				$updateNotes();

				CustomForm::create($player, $titleObs)
					->closeButton()
					->header("Control Panel")
					->label($notes)
					->divider($dividerVisible)
					->textField("Notes", $notesField, "Edit text to trigger subscribe", null, $advancedVisible)
					->spacer($advancedVisible)
					->button("Toggle Action disabled", function() use ($buttonDisabled, $updateNotes) : void{
						$buttonDisabled->setData(!$buttonDisabled->getData());
						$updateNotes();
					})
					->button("Toggle Advanced visible", function() use ($advancedVisible, $titleObs, $updateNotes) : void{
						$advancedVisible->setData(!$advancedVisible->getData());
						$titleObs->setData("Case 4 - advanced " . ($advancedVisible->getData() ? "ON" : "OFF"));
						$updateNotes();
					})
					->button("Toggle Divider", function() use ($dividerVisible, $updateNotes) : void{
						$dividerVisible->setData(!$dividerVisible->getData());
						$updateNotes();
					})
					->button("Action", function() use ($notesField) : void{
						$this->getLogger()->info("[DDUI] case 4 action note: {$notesField->getData()}");
					}, $buttonDisabled, "ButtonOptions.disabled via Observable")
					->show()
					->then(function(bool $wasShown) : void{
						$this->getLogger()->info("[DDUI] case 4 shown: " . ($wasShown ? "true" : "false"));
					})
					->catch(function(\Throwable $e) : void{
						$this->getLogger()->error("[DDUI] case 4 error: {$e->getMessage()}");
					});
				break;
			case 5:
				$minValue = Observable::create(0, false);
				$maxValue = Observable::create(10, false);
				$sliderValue = Observable::create(5, true);
				$sliderLabel = Observable::create("Range 0-10", false);

				$sliderValue->subscribe(function(int|float $v) use ($minValue, $maxValue, $sliderLabel) : void{
					$sliderLabel->setData("Range {$minValue->getData()}-{$maxValue->getData()} | value={$v}");
				});

				$form = CustomForm::create($player, "Case 5 - Observable min/max")
					->header("Slider + server update")
					->label($sliderLabel)
					->slider("Value", $sliderValue, $minValue, $maxValue, "Min/Max comes from Observable<number>", null, 1)
					->button("Increase max", function() use ($maxValue, $minValue, $sliderLabel, $sliderValue) : void{
						$maxValue->setData($maxValue->getData() + 5);
						$sliderLabel->setData("Range {$minValue->getData()}-{$maxValue->getData()} | value={$sliderValue->getData()}");
					})
					->button("Decrease min", function() use ($minValue, $maxValue, $sliderLabel, $sliderValue) : void{
						$minValue->setData($minValue->getData() - 1);
						$sliderLabel->setData("Range {$minValue->getData()}-{$maxValue->getData()} | value={$sliderValue->getData()}");
					})
					->closeButton();

				$form->show()
					->then(function(bool $wasShown) : void{
						$this->getLogger()->info("[DDUI] case 5 shown: " . ($wasShown ? "true" : "false"));
					})
					->catch(function(\Throwable $e) : void{
						$this->getLogger()->error("[DDUI] case 5 error: {$e->getMessage()}");
					});

				$this->getScheduler()->scheduleDelayedTask(new ClosureTask(function() use ($form, $maxValue, $minValue, $sliderLabel, $sliderValue) : void{
					if($form->isShowing()){
						$maxValue->setData(20);
						$sliderLabel->setData("Range {$minValue->getData()}-{$maxValue->getData()} | value={$sliderValue->getData()}");
					}
				}), 40);
				break;
			case 6:
				$running = Observable::create(false, true);
				$runtime = Observable::create(0, false);
				$runtimeLabel = Observable::create("Runtime: 0", false);
				$closeHintVisible = Observable::create(true, false);

				$runtime->subscribe(function(int|float $v) use ($runtimeLabel) : void{
					$runtimeLabel->setData("Runtime: {$v}");
				});

				$form = CustomForm::create($player, "Case 6 - close() + observe")
					->header("Runtime tester")
					->toggle("Running", $running, "If ON, runtime increases every second")
					->label($runtimeLabel)
					->spacer($closeHintVisible)
					->label("Use the Close form() button to close it from callback", $closeHintVisible)
					->button("Toggle close hint", function() use ($closeHintVisible) : void{
						$closeHintVisible->setData(!$closeHintVisible->getData());
					})
					->button("Reset runtime", function() use ($runtime) : void{
						$runtime->setData(0);
					})
					->button("Close form()", function() use (&$form) : void{
						try{
							$form->close();
						}catch(\Throwable $e){
							$this->getLogger()->error("[DDUI] case 6 close error: {$e->getMessage()}");
						}
					})
					->closeButton();

				$form->show()
					->then(function(bool $wasShown) : void{
						$this->getLogger()->info("[DDUI] case 6 shown: " . ($wasShown ? "true" : "false"));
					})
					->catch(function(\Throwable $e) : void{
						$this->getLogger()->error("[DDUI] case 6 error: {$e->getMessage()}");
					});

				$tickerId = 0;
				$loop = function() use (&$loop, &$tickerId, $form, $running, $runtime) : void{
					if(!$form->isShowing()){
						return;
					}
					if($running->getData() === true){
						$runtime->setData($runtime->getData() + 1);
					}
					$tickerId++;
					if($tickerId < 200){
						$this->getScheduler()->scheduleDelayedTask(new ClosureTask(function() use (&$loop) : void{
							$loop();
						}), 20);
					}
				};

				$this->getScheduler()->scheduleDelayedTask(new ClosureTask(function() use ($loop) : void{
					$loop();
				}), 20);
				break;

			default:
				$player->sendMessage("Invalid data!");
		}
	}

	public function onPlayerChat(PlayerChatEvent $event) : void{
		if($event->getMessage() === "ui test"){
			$this->showActionForm($event->getPlayer());
		}elseif($event->getMessage() === "ui test2"){
			$this->deferShowForm($event->getPlayer());
		}
	}
}